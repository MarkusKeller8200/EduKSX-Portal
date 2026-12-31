<?php

namespace App\Http\Controllers\Admin;

use App\Dienste\Stammdatenimport;
use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/** Import aus CSV: Vorschau, dann Übernehmen derselben Datei. Zwischen den Schritten liegt die Datei nur im Browser. */
final class ImportController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('admin/import', ['vorschau' => null, 'spalten' => Stammdatenimport::COLUMNS]);
    }

    /** Ohne Prüfsumme die Vorschau, mit Prüfsumme die Übernahme genau dieser Vorschau */
    public function store(Request $request, Stammdatenimport $import): Response|RedirectResponse
    {
        $request->validate(['pruefsumme' => ['nullable', 'string', 'size:64']]);
        $content = $this->content($request);
        if (! $request->filled('pruefsumme')) {
            return Inertia::render('admin/import', ['vorschau' => $import->preview($content), 'spalten' => Stammdatenimport::COLUMNS]);
        }
        try {
            $n = $import->apply($content, $request->string('pruefsumme')->toString());
        } catch (QueryException $e) {
            // Die Meldung der Datenbank enthält die Werte der Zeile, also Namen: nur der Code kommt ins Protokoll
            report(new RuntimeException("Import aus CSV abgebrochen, Datenbankfehler {$e->getCode()}"));
            throw ValidationException::withMessages(['datei' => 'Die Datenbank hat den Import abgewiesen. Es wurde nichts übernommen. Bitte die Vorschau neu erstellen.']);
        }

        return redirect('/admin/lernende')->with('status', "Übernommen: {$n['klassen']} Klassen, {$n['lernende']} Lernende, {$n['konten']} neue Konten, {$n['beziehungen']} Beziehungen. Neue Konten laden Sie unter «Konten» ein.");
    }

    private function content(Request $request): string
    {
        $request->validate(['datei' => ['required', 'file', 'max:2048', 'extensions:csv,txt']], ['datei.*' => 'Bitte eine CSV-Datei bis 2 MB wählen.']);
        $file = $request->file('datei');

        return $file instanceof UploadedFile ? $file->getContent() : '';
    }
}
