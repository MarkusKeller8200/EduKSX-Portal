<?php

namespace App\Http\Controllers;

use App\Support\AppVersion;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Seiten der Fusszeile (W1–W13 der Modulvorlage) und die Unterlagen für Entwickler. */
class InfoController extends Controller
{
    public function hilfe(): Response
    {
        return $this->text('hilfe', 'Hilfe');
    }

    public function kiHinweise(): Response
    {
        return $this->text('ki-hinweise', 'Hinweise zu KI');
    }

    public function rechtliches(): Response
    {
        return $this->text('rechtliches', 'Rechtliches und Lizenzen');
    }

    public function datenschutz(): Response
    {
        return $this->text('datenschutz', 'Datenschutz');
    }

    public function impressum(): Response
    {
        return Inertia::render('info/impressum', ['impressum' => config('portal.imprint')]);
    }

    public function versionen(): Response
    {
        return Inertia::render('info/versionen', ['versionen' => AppVersion::changelog()]);
    }

    public function sitemap(): Response
    {
        return Inertia::render('info/sitemap');
    }

    public function entwickler(): Response
    {
        return $this->text('entwickler', 'Für Entwickler:innen');
    }

    private function text(string $file, string $title): Response
    {
        $html = Str::markdown((string) file_get_contents(resource_path("inhalt/{$file}.md")), ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return Inertia::render('info/text', ['titel' => $title, 'html' => $html]);
    }
}
