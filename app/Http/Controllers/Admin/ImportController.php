<?php

namespace App\Http\Controllers\Admin;

use App\Dienste\Stammdatenimport;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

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
        $n = $import->apply($content, $request->string('pruefsumme')->toString());

        return redirect('/admin/lernende')->with('status', "Übernommen: {$n['klassen']} Klassen, {$n['lernende']} Lernende, {$n['konten']} neue Konten, {$n['beziehungen']} Beziehungen. Neue Konten laden Sie unter «Konten» ein.");
    }

    private function content(Request $request): string
    {
        $request->validate(['datei' => ['required', 'file', 'max:2048', 'extensions:csv,txt']], ['datei.*' => 'Bitte eine CSV-Datei bis 2 MB wählen.']);
        $file = $request->file('datei');

        return $file instanceof UploadedFile ? $file->getContent() : '';
    }
}
