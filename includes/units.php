<?php
// Website ke test sections. Naya section aaye to yahan ek line jorni hai.
// key = UNIT.id + "/" + category id (quiz.js yehi bhejta hai)
return [
    'c11-eng-pw/pairs' => [
        'name'  => 'Pair of Words',
        'class' => '11',
        'tests' => 11,
        'link'  => 'english11-pair-of-words.html#pairs-',   // + test number
        'score' => true,
    ],
    'c12-eng-idioms/idioms' => [
        'name'  => 'Idioms',
        'class' => '12',
        'tests' => 10,
        'link'  => 'english12-idioms.html#idioms-',
        'score' => true,
    ],
    'c12-tr/sets' => [
        'name'  => 'Urdu–English Translation',
        'class' => '12',
        'tests' => 65,
        'link'  => 'translation/translation-set-',          // + number + .html
        'end'   => '.html',
        'score' => false,                                    // sirf "complete"
        'word'  => 'sets',
    ],
];