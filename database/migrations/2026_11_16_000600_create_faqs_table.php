<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Questions fréquentes gérées une par une dans le tableau de bord.
     * Les questions déjà saisies dans Paramètres → Contact sont reprises automatiquement.
     */
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 500);
            $table->text('answer')->nullable();
            $table->json('translations')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        $field = config('shop.settings.contact.fields.faq_items', []);
        $stored = DB::table('settings')->whereIn('key', ['faq_items', 'faq_items_en', 'faq_items_ar'])->pluck('value', 'key');
        $text = fn (string $key, ?string $default) => $stored->has($key) ? (string) $stored[$key] : (string) $default;

        $fr = $this->parse($text('faq_items', $field['default'] ?? ''));
        $tr = [
            'en' => $this->parse($text('faq_items_en', $field['i18n']['en'] ?? '')),
            'ar' => $this->parse($text('faq_items_ar', $field['i18n']['ar'] ?? '')),
        ];
        $now = now();
        foreach ($fr as $i => $item) {
            $translations = [];
            foreach ($tr as $locale => $items) {
                if (isset($items[$i])) {
                    $translations[$locale] = array_filter(['question' => $items[$i]['q'], 'answer' => $items[$i]['a']], 'strlen');
                }
            }
            DB::table('faqs')->insert([
                'question' => $item['q'],
                'answer' => $item['a'] ?: null,
                'translations' => $translations ? json_encode($translations, JSON_UNESCAPED_UNICODE) : null,
                'is_active' => true,
                'position' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        DB::table('settings')->whereIn('key', ['faq_items', 'faq_items_en', 'faq_items_ar'])->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }

    /** Ancien format : un paragraphe par question, 1re ligne = question, le reste = réponse. */
    private function parse(string $raw): array
    {
        $raw = trim(str_replace("\r\n", "\n", $raw));
        $items = [];
        foreach ($raw === '' ? [] : preg_split("/\n\s*\n/", $raw) as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), 'strlen'));
            if ($lines) {
                $items[] = ['q' => array_shift($lines), 'a' => implode("\n", $lines)];
            }
        }

        return $items;
    }
};
