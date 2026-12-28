<?php
/* Icônes « expertise » redessinées en vectoriel pour être animées. Clé = icône d'origine de la médiathèque :
   si une autre image est choisie dans l'admin, c'est elle qui s'affiche. */
$svg = fn(string $name, string $body) => '<svg class="xicon xicon-' . $name . '" viewBox="0 0 400 400" aria-hidden="true" focusable="false"><circle class="ring" cx="200" cy="200" r="197"/>' . $body . '</svg>';
$check = fn(int $y) => '<rect class="line" x="112" y="' . $y . '" width="38" height="38"/><path class="line tick" pathLength="1" d="M121 ' . ($y + 19) . 'l10 10 30-35"/>';
$row = fn(int $a, int $b) => '<path class="line row" pathLength="1" d="M182 ' . $a . 'H293"/><path class="line row" pathLength="1" d="M182 ' . $b . 'H293"/>';
$car = 'M112 217l24-54q6-13 22-13h82q16 0 22 13l24 54h4v78h-32v-19H144v19h-36v-78z';

return [
  'fb73b309-6e77-48fb-97f6-e192032e5511' => $svg('search',
    '<g class="glass"><circle class="line" cx="177" cy="177" r="61"/><path class="line" d="M222 222l62 62"/><path class="line glint" pathLength="1" d="M141 170q5-30 36-35"/></g>'),

  'e9632d36-9d02-452f-8f93-62bf19939960' => $svg('finance',
    '<g class="back"><path class="line" d="M270 165h28a16 16 0 0 1 16 16v55a16 16 0 0 1-16 16h-16v30l-30-29h-57q-18-1-22-18"/></g>'
    . '<g class="front"><path class="line" d="M109 118h139a22 22 0 0 1 22 22v70a22 22 0 0 1-22 22h-85l-33 36v-36h-21a22 22 0 0 1-22-22v-70a22 22 0 0 1 22-22z"/>'
    . '<g class="euro"><path class="line" d="M205 147c-37-12-44 13-44 31s7 45 44 32M145 171h45M145 188h41"/></g></g>'),

  '196129da-9c73-4a72-8550-43b8bbf65953' => $svg('clean',
    '<clipPath id="xclean"><path d="' . $car . '"/></clipPath>'
    . '<path class="fill" d="' . $car . 'M93 200h26v16H93zM279 200h24v16h-24z"/><path class="hole" d="M150 168h98l17 42H133z"/><circle class="hole" cx="138" cy="243" r="13"/><circle class="hole" cx="259" cy="243" r="13"/>'
    . '<g clip-path="url(#xclean)"><path class="shine" d="M70 140h44l-40 165H30z"/></g>'
    . '<path class="line spark s1" d="M197 103v24M185 115h24"/><path class="line spark s2" d="M110 158v20M100 168h20"/><path class="line spark s3" d="M286 140v24M274 152h24"/>'),

  '44b976ea-5815-4c66-8b60-692ecdaa94b4' => $svg('list',
    $check(116) . $row(121, 145) . $check(184) . $row(192, 215) . $check(254) . $row(257, 281)),

  'e813c272-0e97-46c6-ac70-cd0b67af2a36' => $svg('drive',
    '<g class="body"><path class="fill" d="M97 188l28-58q6-13 21-13h76q14 0 20 13l26 55v51H127v16H97zM84 162h24v17H84zM262 162h17v17h-17z"/><path class="hole" d="M140 133h86l17 39H122z"/><circle class="hole lamp" cx="124" cy="203" r="13"/></g>'
    . '<circle class="hole" cx="260" cy="230" r="59"/><g class="wheel"><circle class="fill" cx="260" cy="230" r="52"/>'
    . '<path class="hole" d="M221 220q39-34 78 0q-39-10-78 0zM220 238q29 1 31 38q-25-10-31-38zM300 238q-29 1-31 38q25-10 31-38z"/><circle class="hole" cx="260" cy="229" r="7"/></g>'),

  '3fc1e4f3-56f9-4167-8426-449056b40680' => $svg('delivery',
    '<g class="truck"><g class="load"><path class="line" d="M120 196v-62h142v110h-74M145 244h-25v-13M262 148h30q7 0 8 8l4 34h10l8 14v40h-16M262 190h42M262 244h2"/></g>'
    . '<g class="w w1"><circle class="line" cx="166" cy="246" r="20"/><path class="line spoke" d="M166 232v28"/></g>'
    . '<g class="w w2"><circle class="line" cx="285" cy="246" r="20"/><path class="line spoke" d="M285 232v28"/></g></g>'
    . '<path class="line speed v1" d="M92 201h48"/><path class="line speed v2" d="M80 216h80"/><path class="line speed v3" d="M105 230h38"/>'),
];
