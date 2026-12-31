<?php

namespace App\Dienste;

use App\Models\Message;
use App\Models\MessageAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Dateien an Nachrichten (docs/KONZEPT-PORTAL.md §5.6), verschlüsselt in der Ablage. Die Art bestimmt der Inhalt, nie der Name;
 * aus Fotos verschwinden Aufnahmeort und Gerät. Gespeichert wird nur, was die Virenprüfung bestanden hat.
 */
final class Anhaenge
{
    public const FOLDER = 'anhaenge';

    public const MAX_FILES = 3;

    /** Zusammen, damit eine Anfrage unter der Grenze des Servers bleibt */
    public const MAX_BYTES = 10 * 1024 * 1024;

    private const MAGIC = ['application/pdf' => '%PDF-', 'image/jpeg' => "\xFF\xD8\xFF", 'image/png' => "\x89PNG\r\n\x1A\n"];

    public function __construct(private readonly Virenpruefung $scanner) {}

    /**
     * @param  array<array-key, UploadedFile>  $files
     * @return list<array{file_name_encrypted: string, media_type: string, file_size: int, storage_path: string}>
     */
    public function store(array $files): array
    {
        $contents = array_map(fn (UploadedFile $f): string => (string) $f->get(), array_values($files));
        if (array_sum(array_map(strlen(...), $contents)) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['dateien' => 'Die Dateien dürfen zusammen höchstens 10 MB gross sein.']);
        }
        $types = array_map(self::type(...), $contents);
        $this->scanner->assertClean($contents, 'dateien');
        $out = [];
        foreach (array_values($files) as $i => $file) {
            $content = match ($types[$i]) {
                'image/jpeg' => self::cleanJpeg($contents[$i]),
                'image/png' => self::cleanPng($contents[$i]),
                default => $contents[$i],
            };
            $path = self::FOLDER.'/'.Str::uuid7().'.enc';
            Storage::disk('local')->put($path, Crypt::encryptString($content));
            $out[] = ['file_name_encrypted' => Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 180, ''), 'media_type' => $types[$i], 'file_size' => strlen($content), 'storage_path' => $path];
        }

        return $out;
    }

    /** @param  list<array{file_name_encrypted: string, media_type: string, file_size: int, storage_path: string}>  $files */
    public function attach(Message $message, array $files): void
    {
        foreach ($files as $file) {
            MessageAttachment::query()->create([...$file, 'message_id' => $message->id]);
        }
    }

    public static function content(MessageAttachment $attachment): string
    {
        return Crypt::decryptString((string) Storage::disk('local')->get($attachment->storage_path));
    }

    /** Dateien, auf die keine Nachricht mehr zeigt. Junge bleiben: Ihre Nachricht entsteht vielleicht gerade. */
    public static function sweep(bool $dry): int
    {
        $disk = Storage::disk('local');
        $used = DB::table('message_attachments')->pluck('storage_path')->flip();
        $unused = array_filter($disk->files(self::FOLDER), fn (string $f): bool => ! $used->has($f) && $disk->lastModified($f) < now()->subHour()->getTimestamp());
        if (! $dry) {
            $disk->delete($unused);
        }

        return count($unused);
    }

    private static function type(string $content): string
    {
        foreach (self::MAGIC as $type => $magic) {
            if (str_starts_with($content, $magic)) {
                return $type;
            }
        }

        throw ValidationException::withMessages(['dateien' => 'Möglich sind nur PDF und Bilder (JPG, PNG).']);
    }

    /**
     * JPEG ohne die Abschnitte APP1 bis APP13, APP15 und Kommentar (Exif, XMP, IPTC) und ohne alles nach dem Bildende
     * (z. B. das Video eines «Motion Photo»); Farbprofil in APP2 und Bilddaten bleiben.
     */
    private static function cleanJpeg(string $jpeg): string
    {
        $out = substr($jpeg, 0, 2);
        $at = 2;
        while ($at + 4 <= strlen($jpeg) && $jpeg[$at] === "\xFF") {
            $marker = ord($jpeg[$at + 1]);
            if ($marker === 0xFF) {   // Füllbyte
                $at++;

                continue;
            }
            $length = 2 + ord($jpeg[$at + 2]) * 256 + ord($jpeg[$at + 3]);
            if ($marker === 0xDA) {   // Bilddaten bis zum nächsten Abschnitt; FF00 und FFD0 bis FFD7 gehören dazu
                if (preg_match('/\xFF[^\x00\xD0-\xD7\xFF]/', $jpeg, $next, PREG_OFFSET_CAPTURE, $at + $length) !== 1) {
                    return $out.substr($jpeg, $at)."\xFF\xD9";   // abgebrochene Übertragung
                }
                $length = $next[0][1] - $at;
                if ($next[0][0] === "\xFF\xD9") {
                    return $out.substr($jpeg, $at, $length + 2);
                }
            }
            $drop = $marker === 0xFE || ($marker >= 0xE1 && $marker <= 0xEF && ! in_array($marker, [0xE2, 0xEE], true));
            $out .= $drop ? '' : substr($jpeg, $at, $length);
            $at += $length;
        }

        throw self::unreadable();
    }

    /** PNG nur mit den Abschnitten für Bild und Farbe, ohne Texte, Exif, Zeitpunkt und alles nach dem Bildende */
    private static function cleanPng(string $png): string
    {
        $out = substr($png, 0, 8);
        $at = 8;
        while ($at + 12 <= strlen($png)) {
            $length = 12 + (int) (unpack('N', $png, $at)[1] ?? 0);
            $type = substr($png, $at + 4, 4);
            $out .= in_array($type, ['IHDR', 'PLTE', 'IDAT', 'IEND', 'tRNS', 'gAMA', 'cHRM', 'sRGB', 'iCCP', 'sBIT', 'bKGD', 'pHYs'], true) ? substr($png, $at, $length) : '';
            if ($type === 'IEND') {
                return $out;
            }
            $at += $length;
        }

        throw self::unreadable();
    }

    private static function unreadable(): ValidationException
    {
        return ValidationException::withMessages(['dateien' => 'Ein Bild lässt sich nicht lesen. Bitte als JPG oder PNG speichern und nochmals wählen.']);
    }
}
