<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;

/** Questions fréquentes affichées sur les pages Contact et À propos. */
class FaqController extends Controller
{
    public function index()
    {
        return view('admin.faqs.index', [
            'faqs' => Faq::ordered()->get(),
            'faq' => new Faq(['is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        $faq = new Faq;
        $faq->fill($this->data($request, $faq) + ['position' => (int) Faq::max('position') + 1])->save();

        return redirect()->route('admin.faqs.index')->with('success', 'Question ajoutée.');
    }

    public function edit(Faq $faq)
    {
        return view('admin.faqs.edit', compact('faq'));
    }

    public function update(Request $request, Faq $faq)
    {
        $faq->update($this->data($request, $faq));

        return redirect()->route('admin.faqs.index')->with('success', 'Question mise à jour.');
    }

    public function toggle(Faq $faq)
    {
        $faq->update(['is_active' => ! $faq->is_active]);

        return back()->with('success', $faq->is_active ? 'Question affichée sur le site.' : 'Question masquée.');
    }

    /** Monte ou descend une question d'un cran. */
    public function move(Faq $faq, string $direction)
    {
        abort_unless(in_array($direction, ['haut', 'bas'], true), 404);
        $list = Faq::ordered()->get()->values();
        $i = $list->search(fn ($f) => $f->id === $faq->id);
        $j = $direction === 'haut' ? $i - 1 : $i + 1;
        if ($i !== false && isset($list[$j])) {
            $swap = $list[$i];
            $list[$i] = $list[$j];
            $list[$j] = $swap;
        }
        foreach ($list as $pos => $item) {
            if ($item->position !== $pos + 1) {
                $item->update(['position' => $pos + 1]);
            }
        }

        return back();
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();

        return back()->with('success', 'Question supprimée.');
    }

    private function data(Request $request, Faq $faq): array
    {
        $data = $request->validate([
            'question' => 'required|string|max:500',
            'answer' => 'nullable|string|max:5000',
            'translations' => 'nullable|array',
            'translations.*.question' => 'nullable|string|max:500',
            'translations.*.answer' => 'nullable|string|max:5000',
        ], [], [
            'question' => 'question', 'answer' => 'réponse',
            'translations.*.question' => 'question traduite', 'translations.*.answer' => 'réponse traduite',
        ]);

        return [
            'question' => $data['question'],
            'answer' => $data['answer'] ?? null,
            'translations' => $faq->mergeTranslations($data['translations'] ?? []),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
