<?php
// Question bank of the Paper Generator. The files are in domains/super30.pk/locked/ (not on GitHub).
// New chapter: upload bank-c11-uN.json or bank-c12-uN.json. It shows here by itself.

const PAPER_MCQ = [
    '11' => ['syn' => ['Synonyms', 'Choose the correct meaning of the underlined word.'],
             'info' => ['Information-based MCQs', 'Choose the correct answer.'],
             'verbs' => ['Correct use of verbs', 'Choose the correct form of the verb.'],
             'ex' => ['Textbook exercise MCQs', 'Choose the correct answer.']],
    '12' => ['syn' => ['Synonyms', 'Choose the correct meaning of the underlined word.'],
             'prep' => ['Prepositions', 'Choose the correct preposition.'],
             'corr' => ['Correct sentence', 'Choose the correct sentence.']],
];

// Where a short question comes from
const PAPER_SQ = ['textbook', 'pre-reading', 'while-reading', 'additional'];

function paper_json($file) {
    $p = dirname(__DIR__, 2) . '/locked/' . $file;
    return is_file($p) ? json_decode(file_get_contents($p), true) : null;
}

// Idioms / pairs: the first 30 are in the public page file, the rest in locked/
function paper_groups($public, $locked) {
    $all = [];
    $p = dirname(__DIR__) . '/' . $public;
    if (is_file($p)) {
        $js = file_get_contents($p);
        $a = strpos($js, '{');
        $d = json_decode(substr($js, $a, strrpos($js, '}') - $a + 1), true);
        foreach ($d['free'] ?? [] as $g) foreach ($g as $x) $all[] = $x;
    }
    if (!$all) return [];
    foreach (paper_json($locked)['groups'] ?? [] as $g) foreach ($g as $x) $all[] = $x;
    return $all;
}

// All questions of one class: ['chapters' => [...], 'pool' => [pool name => [id => item]]]
function paper_bank($class) {
    static $done = [];
    if (isset($done[$class])) return $done[$class];
    $ch = [];
    $pool = [];
    foreach (glob(dirname(__DIR__, 2) . "/locked/bank-c$class-u*.json") ?: [] as $f) {
        if (!preg_match('/-u(\d+)\.json$/', $f, $m)) continue;
        $d = json_decode(file_get_contents($f), true);
        if (!$d) continue;
        $n = (int) $m[1];
        $ch[$n] = $d['title'];
        foreach ($d['items'] as $x) {
            $x['ch'] = $n;
            if ($x['type'] === 'mcq') {
                if (isset(PAPER_MCQ[$class][$x['section']])) $pool[$x['section']][$x['id']] = $x;
            } elseif ($x['type'] === 'short') {
                $pool['sq'][$x['id']] = $x;
            } elseif ($x['type'] === 'punctuation' && ($x['marks'] ?? 0) == 5) {
                $pool['punct'][$x['id']] = $x;
            } elseif ($x['type'] === 'translation') {
                $pool['passage'][$x['id']] = $x;
            }
        }
    }
    ksort($ch);
    foreach (paper_json("bank-c$class-lists.json")['items'] ?? [] as $x) {
        $key = ['passage' => 'urdu'][$x['section']] ?? $x['section'];
        $pool[$key][$x['id']] = $x;
    }
    $words = $class === '12'
        ? paper_groups('english12-idioms-list-data.js', 'c12-idioms-list.json')
        : paper_groups('english11-pair-of-words-list-data.js', 'c11-pairs-list.json');
    foreach ($words as $i => $x) {
        $key = $class === '12' ? 'idiom' : 'pair';
        $id = "$key-" . ($i + 1);
        $pool[$key][$id] = ['id' => $id, 'no' => $i + 1, 'x' => $x];
    }
    // Additional idioms / pairs (the locked lists)
    $key = $class === '12' ? 'idiomadd' : 'pairadd';
    foreach (paper_json($class === '12' ? 'c12-idioms-additional.json' : 'c11-pairs-additional.json') ?? [] as $i => $x) {
        $id = "$key-" . ($i + 1);
        $pool[$key][$id] = ['id' => $id, 'no' => $i + 1, 'x' => $x];
    }
    return $done[$class] = ['chapters' => $ch, 'pool' => $pool];
}

// What the form needs: names and numbers only, never the questions of the chapters
function paper_menu($class) {
    $b = paper_bank($class);
    $m = ['chapters' => [], 'mcq' => [], 'lists' => []];
    foreach ($b['chapters'] as $n => $t) {
        $c = [];
        foreach (array_merge(array_keys(PAPER_MCQ[$class]), ['sq', 'punct', 'passage']) as $k) {
            $c[$k] = count(array_filter($b['pool'][$k] ?? [], fn($x) => $x['ch'] === $n));
        }
        foreach (PAPER_SQ as $s) $c[$s] = count(array_filter($b['pool']['sq'] ?? [], fn($x) => $x['ch'] === $n && ($x['source'] ?? '') === $s));
        $m['chapters'][] = ['n' => $n, 'title' => $t, 'count' => $c];
    }
    foreach (PAPER_MCQ[$class] as $k => $v) $m['mcq'][] = ['key' => $k, 'name' => $v[0]];
    foreach (['letter', 'application', 'story', 'essay', 'urdu', 'idiom', 'idiomadd', 'pair', 'pairadd'] as $k) {
        foreach ($b['pool'][$k] ?? [] as $id => $x) {
            $r = ['id' => $id, 't' => $x['title'] ?? ''];
            if ($k === 'story') $r['m'] = paper_moral($x);
            if ($k === 'urdu') $r['u'] = $x['start'];
            if ($k === 'idiom' || $k === 'idiomadd') $r['t'] = $x['x']['w'];
            if ($k === 'pair' || $k === 'pairadd') $r['t'] = implode(', ', array_column($x['x'], 'w'));
            $m['lists'][$k][] = $r;
        }
    }
    return $m;
}

// Two items with the same sentence must not come in one paper
function paper_same($x) {
    if (($x['section'] ?? '') === 'corr') return 'c:' . implode('|', $x['options']);
    return isset($x['q']) ? preg_replace('/[^a-z\x{0600}-\x{06FF}]/u', '', mb_strtolower($x['q'])) : $x['id'];
}

// The items from which a part may pick
// $from = short questions: the chosen sources (names of PAPER_SQ)
function paper_scope($class, $pool, $chapters, $ids, $from = PAPER_SQ) {
    $all = paper_bank($class)['pool'][$pool] ?? [];
    if ($pool === 'sq') $all = array_filter($all, fn($x) => in_array($x['source'] ?? '', $from, true));
    if ($ids) return array_intersect_key($all, array_flip($ids));
    if ($chapters) return array_filter($all, fn($x) => !isset($x['ch']) || in_array($x['ch'], $chapters, true));
    return $all;
}

// Pick $n items. Chapters share the questions equally.
function paper_pick($items, $n, &$used) {
    $by = [];
    foreach ($items as $x) $by[$x['ch'] ?? 0][] = $x;
    foreach ($by as &$g) shuffle($g);
    unset($g);
    $keys = array_keys($by);
    shuffle($keys);
    $out = [];
    while (count($out) < $n && $by) {
        foreach ($keys as $k) {
            if (count($out) >= $n) break;
            while (!empty($by[$k])) {
                $x = array_pop($by[$k]);
                $s = paper_same($x);
                if (isset($used[$s])) continue;
                $used[$s] = 1;
                $out[] = $x;
                break;
            }
            if (empty($by[$k])) unset($by[$k]);
        }
        $keys = array_values(array_filter($keys, fn($k) => isset($by[$k])));
    }
    return $out;
}

// The moral that stands for a story in the paper (the best known one, never the same for two stories)
function paper_moral($x) {
    $use = ['The Hunter and His Faithful Dog' => 'Haste makes waste',          // asked in 3 board papers of 2026
            'The Bee and the Dove' => 'Kindness never goes unrewarded',
            'The Hen that Laid Golden Eggs' => 'All covet, all lose',
            'King Midas and the Golden Touch' => 'Be careful what you wish for'];
    return $use[$x['title']] ?? rtrim($x['morals'][0], '.');
}

// One item as the page shows it. Only the MCQs carry their answer (the key has objectives only).
function paper_show($pool, $x, $by = '') {
    $r = ['id' => $x['id'], 'pool' => $pool];
    if (isset($x['options'])) return $r + ['q' => $x['q'], 'o' => $x['options'], 'a' => $x['answer']];
    switch ($pool) {
        case 'letter': case 'application': return $r + ['q' => 'Write ' . ($pool === 'letter' ? 'a ' : 'an ') . lcfirst($x['title']) . '.'];
        case 'essay': return $r + ['q' => $x['title']];
        case 'story': return $r + ['q' => $by === 'title' ? $x['title'] : paper_moral($x)];
        case 'idiom': case 'idiomadd': return $r + ['q' => $x['x']['w']];
        case 'pair': case 'pairadd': return $r + ['q' => preg_replace('/ \((noun|verb|adjective|adverb)\)/', '', implode(', ', array_column($x['x'], 'w')))];
    }
    return $r + ['q' => $x['q']];
}
