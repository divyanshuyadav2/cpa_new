<?php

namespace App\Services;

/**
 * Classifies a catalog item as prescription ('rx'), over-the-counter wellness ('otc')
 * or household ('home_care') from its name / composition / salt.
 *
 * Design rule: legal safety first. Anything not positively recognised as OTC or home care
 * stays 'rx' (licensed retailers only). Prescription markers always win over wellness words.
 */
class ProductClassifier
{
    public const RX = 'rx';
    public const OTC = 'otc';
    public const HOME_CARE = 'home_care';

    /** Explicit prescription / injectable / surgical markers (matched as whole words). */
    private const RX_MARKERS = '/\b(nrx|rx|inj|injection|infusion|inf|vial|amp|ampoule|iv|sch(?:edule)?[\s\-_.]*(?:h1?|x)|suture|sutures|polyglactin|prolene|chromic|catgut|mesh|cannula|syringe)\b/i';

    /** Active ingredients that are Schedule H/H1/X, psychotropic, critical antibiotics or chronic-care drugs. */
    public const RESTRICTED_INGREDIENTS = [
        'clonazepam', 'alprazolam', 'diazepam', 'lorazepam', 'clobazam', 'chlordiazepoxide',
        'tramadol', 'pregabalin', 'gabapentin', 'zolpidem', 'etizolam', 'tapentadol',
        'paroxetine', 'duloxetine', 'sertraline', 'escitalopram', 'venlafaxine', 'fluoxetine',
        'olanzapine', 'quetiapine', 'risperidone', 'haloperidol', 'amisulpride',
        'divalproex', 'valproat', 'levetiracetam', 'carbamazepine', 'oxcarbazepine',
        'codeine', 'buprenorphine', 'nitrazepam', 'midazolam', 'ketamine',
        'azithromycin', 'amoxicillin', 'cefixime', 'ciprofloxacin', 'meropenem',
        'levofloxacin', 'ceftriaxone', 'clarithromycin', 'moxifloxacin', 'cefpodoxime',
        'piperacillin', 'linezolid', 'vancomycin', 'imipenem', 'colistin',
        'metformin', 'glimepiride', 'insulin', 'telmisartan', 'amlodipine', 'atorvastatin',
        'rosuvastatin', 'clopidogrel', 'warfarin', 'prednisolone', 'dexamethasone',
        'methotrexate', 'ondansetron', 'pantoprazole', 'rabeprazole', 'esomeprazole',
    ];

    /** Stems (prefix match on a word start) that identify non-prescription wellness items. */
    private const OTC_STEMS = [
        'vitamin', 'multivit', 'multi vit', 'b complex', 'bcomplex', 'protein', 'whey', 'psyllium',
        'isabgol', 'isabpure', 'isvol', 'isab ', 'fibre', 'fiber', 'omega', 'fish oil', 'collagen',
        'biotin', 'spirulina', 'probiotic', 'electrolyte', 'glucose', 'nutrition', 'nutri ',
        'ashwagandha', 'chyawanprash', 'shilajit', 'moringa', 'multimineral',
        'sanitiz', 'moisturi', 'sunscreen', 'shampoo', 'toothpaste', 'mouthwash', 'talc',
        'face wash', 'facewash', 'soap', 'bandage', 'cotton', 'thermometer', 'glucometer',
        'oximeter', 'condom', 'pregnancy kit', 'surgical mask', 'face mask', 'diaper', 'wipes',
        'energy drink', 'health drink', 'lip balm', 'petroleum jelly',
    ];

    /** Substrings that identify wellness items anywhere inside a brand name (e.g. COFIBER, LIQUIFIBRE). */
    private const OTC_SUBSTRINGS = ['fiber', 'fibre', 'psyllium', 'isabgol'];

    /** Whole-word wellness tokens too short or generic to be safe as stems. */
    private const OTC_WORDS = '/\b(ors|vit ?[a-e]|vit ?d3|calcium|bcaa|gainer)\b/i';

    private const HOME_CARE_STEMS = [
        'toilet cleaner', 'toilet clean', 'hand wash', 'handwash', 'dish wash', 'dishwash',
        'detergent', 'floor cleaner', 'surface cleaner', 'glass cleaner', 'phenyl', 'bleach',
        'laundry', 'fabric', 'disinfectant', 'cleaner', 'air freshener', 'room freshener',
        'mosquito', 'cockroach', 'scrub',
    ];

    /**
     * @return array{type:string, reason:string}
     */
    public function classify(?string $name, ?string $composition = null, ?string $salt = null): array
    {
        $haystack = $this->normalise(trim(($name ?? '') . ' ' . ($composition ?? '') . ' ' . ($salt ?? '')));

        if ($haystack === '') {
            return ['type' => self::RX, 'reason' => 'no data (safe default)'];
        }

        if (preg_match(self::RX_MARKERS, $haystack, $m)) {
            return ['type' => self::RX, 'reason' => 'Rx marker "' . strtolower($m[0]) . '"'];
        }

        foreach (self::RESTRICTED_INGREDIENTS as $ingredient) {
            if (str_contains($haystack, $ingredient)) {
                return ['type' => self::RX, 'reason' => 'restricted ingredient "' . $ingredient . '"'];
            }
        }

        foreach (self::HOME_CARE_STEMS as $stem) {
            if (str_contains(' ' . $haystack, ' ' . $stem)) {
                return ['type' => self::HOME_CARE, 'reason' => 'household keyword "' . $stem . '"'];
            }
        }

        foreach (self::OTC_STEMS as $stem) {
            if (str_contains(' ' . $haystack . ' ', ' ' . $stem)) {
                return ['type' => self::OTC, 'reason' => 'wellness keyword "' . trim($stem) . '"'];
            }
        }

        foreach (self::OTC_SUBSTRINGS as $needle) {
            if (str_contains($haystack, $needle)) {
                return ['type' => self::OTC, 'reason' => 'wellness keyword "' . $needle . '"'];
            }
        }

        if (preg_match(self::OTC_WORDS, $haystack, $m)) {
            return ['type' => self::OTC, 'reason' => 'wellness keyword "' . strtolower($m[0]) . '"'];
        }

        return ['type' => self::RX, 'reason' => 'no OTC match (safe default)'];
    }

    private function normalise(string $text): string
    {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9+]+/', ' ', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }
}
