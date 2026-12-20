<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * @package    qtype
 * @subpackage music
 * @copyright  2013 Eric Brisson
 * @copyright  2026 Roy Huiskes (extensions: solfege, playback)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
// Plugin - generic.
$string['pluginname'] = 'Music';
$string['pluginname_help'] = 'This question type enables the creation of several types of music
 theory exercises using a graphical user interface.';
$string['pluginname_link'] = 'question/type/music';
$string['pluginnamesummary'] = 'Enables the creation of several types of music theory exercises.';
$string['pluginnameadding'] = 'Adding a music question';
$string['pluginnameediting'] = 'Editing a music question';

// Edit form labels and help.
$string['answerlbl'] = 'Answer';
$string['aug6thgr'] = 'German Augmented 6th';
$string['aug6thfr'] = 'French Augmented 6th';
$string['aug6thit'] = 'Italian Augmented 6th';
$string['chordroot'] = 'Chord root';
$string['chordquality'] = 'Chord quality';
$string['chordquality-random'] = 'Possible chord qualities';
$string['clef'] = 'Clef';
$string['clef-random'] = 'Possible clefs';
$string['considerregister'] = 'Include register';
$string['considerregister_help'] = "Indicates whether the note's register is to be
 included as part of the question.";
$string['includealterations'] = 'Include alterations';
$string['includealterations_help'] = 'Indicates whether accidentals are to be
 included as part of the question.';
$string['accidentals-random'] = 'Possible Accidentals';
$string['accidentals-random_help'] = 'Select which accidentals may be used when a note is randomly generated.
 Only used when "Include alterations" is ticked. Select at least one.';
$string['accname_bb'] = '&#9837;&#9837;';
$string['accname_b'] = '&#9837;';
$string['accname_sharp'] = '&#9839;';
$string['accname_x'] = 'x';
$string['includestaticnote'] = 'Include given note';
$string['displaykeysignature'] = 'Display key signature';
$string['direction'] = 'Direction';
$string['givennoteelementgroup'] = 'Given note';
$string['harmonicfunctiontype-random'] = 'Possible harmonic functions';
$string['hfidentifyresponsetypes'] = 'Possible harmonic functions in response';
$string['keymode'] = 'Key';
$string['lbl_harmonicfunction'] = 'Harmonic function';
$string['mode-random'] = 'Possible modes';
$string['musicqtype'] = 'Music question type';
$string['musictheory_intervalelementgroup'] = 'Interval';
$string['musictheory_intervalelementgroup_help'] = 'Indicates the type of interval.';
$string['musictheory_intervalelementgroup_random'] = 'Possible intervals';
$string['nosectonic'] = '[No secondary tonic]';
$string['notelbl'] = 'Note';
$string['quality-random'] = 'Possible qualities';
$string['questionoptions'] = 'Question options';
$string['questiontext'] = 'Question text';
$string['questiontext_help'] = "This field isn't required. If left empty, a question text
 appropriate for the given music question type will be automatically displayed within
 activities. If you do enter text in this field, it will replace the automatically
 generated question text.";
$string['rootposition'] = '[root]';
$string['scaletype-random'] = 'Possible scale types';
$string['possiblescalesinresponse'] = 'Possible scale types in response';
$string['size-random'] = 'Possible sizes';
$string['tonic'] = 'Tonic';
$string['updatemusicqtype'] = 'Update options';

// Music question subtype options.
$string['qtype_note-write'] = 'Note writing';
$string['qtype_note-write-random'] = 'Note writing (random)';
$string['qtype_note-identify'] = 'Note identification';
$string['qtype_note-identify-random'] = 'Note identification (random)';
$string['qtype_keyboard-input'] = 'Keyboard Input';
$string['qtype_keysignature-write'] = 'Key signature writing';
$string['qtype_keysignature-write-random'] = 'Key signature writing (random)';
$string['qtype_keysignature-identify'] = 'Key signature identification';
$string['qtype_keysignature-identify-random'] = 'Key signature identification (random)';
$string['qtype_interval-write'] = 'Interval writing';
$string['qtype_interval-write-random'] = 'Interval writing (random)';
$string['qtype_interval-identify'] = 'Interval identification';
$string['qtype_interval-identify-random'] = 'Interval identification (random)';
$string['qtype_scale-write'] = 'Scale writing';
$string['qtype_scale-write-random'] = 'Scale writing (random)';
$string['qtype_scale-identify'] = 'Scale identification';
$string['qtype_scale-identify-random'] = 'Scale identification (random)';
$string['qtype_chordquality-write'] = 'Chord quality writing';
$string['qtype_chordquality-write-random'] = 'Chord quality writing (random)';
$string['qtype_chordquality-identify'] = 'Chord quality identification';
$string['qtype_chordquality-identify-random'] = 'Chord quality identification (random)';
$string['qtype_harmonicfunction-write'] = 'Harmonic function writing';
$string['qtype_harmonicfunction-write-random'] = 'Harmonic function writing (random)';
$string['qtype_harmonicfunction-identify'] = 'Harmonic function identification';
$string['qtype_harmonicfunction-identify-random'] = 'Harmonic function identification (random)';

// Edit form - grading strategy options and help.
$string['musictheory_gradingstrategy'] = 'Grading strategy';
$string['musictheory_gradingstrategy_help'] = '<p>The grading strategy specifies how the question
 will be graded.</p>
 <p><b>All or nothing</b>: The response is compared to the correct answer. If the response
 is correct, full marks are given. If the answer is incorrect, a mark of zero is given.</p>
';
$string['musictheory_gradingstrategy_scale-write'] = 'Grading strategy';
$string['musictheory_gradingstrategy_scale-write_help'] = '<p>The grading strategy specifies how
 the question will be graded.</p>
 <p><b>All or nothing</b>: The response is compared to the correct answer. If the response
 is correct, full marks are given. If the answer is incorrect, a mark of zero is given.</p>
 <p><b>Partial credit for each correct note</b>:
 A grading strategy that divides the grade evenly by the number of scale notes the user has
 to enter, and awards partial grade for each correct note.</p>
';
$string['qtype_music_strategy_all_or_nothing'] = 'All or nothing';
$string['qtype_music_strategy_chordqualitywrite_allornothing'] = 'All or nothing';
$string['qtype_music_strategy_harmonicfunctionwrite_allornothing'] = 'All or nothing';
$string['qtype_music_strategy_harmonicfunctionid_allornothing'] = 'All or nothing';
$string['qtype_music_strategy_note_allornothing'] = 'All or nothing';
$string['qtype_music_strategy_keyboard_allornothing'] = 'All or nothing';
$string['qtype_music_strategy_scale_creditbynote'] = 'Partial credit for each correct note';

// Note names.
$string['notec'] = 'C';
$string['noted'] = 'D';
$string['notee'] = 'E';
$string['notef'] = 'F';
$string['noteg'] = 'G';
$string['notea'] = 'A';
$string['noteb'] = 'B';

// Clef options.
$string['treble'] = 'Treble';
$string['bass'] = 'Bass';
$string['alto'] = 'Alto';
$string['tenor'] = 'Tenor';
$string['grandstaff'] = 'Grand Staff';

// Key options.
$string['cnmajor'] = 'C major';
$string['gnmajor'] = 'G major';
$string['dnmajor'] = 'D major';
$string['anmajor'] = 'A major';
$string['enmajor'] = 'E major';
$string['bnmajor'] = 'B major';
$string['fsharpmajor'] = 'F&#9839; major';
$string['csharpmajor'] = 'C&#9839; major';
$string['fnmajor'] = 'F major';
$string['bbmajor'] = 'B&#9837; major';
$string['ebmajor'] = 'E&#9837; major';
$string['abmajor'] = 'A&#9837; major';
$string['dbmajor'] = 'D&#9837; major';
$string['gbmajor'] = 'G&#9837; major';
$string['cbmajor'] = 'C&#9837; major';
$string['anminor'] = 'A minor';
$string['enminor'] = 'E minor';
$string['bnminor'] = 'B minor';
$string['fsharpminor'] = 'F&#9839; minor';
$string['csharpminor'] = 'C&#9839; minor';
$string['gsharpminor'] = 'G&#9839; minor';
$string['dsharpminor'] = 'D&#9839; minor';
$string['asharpminor'] = 'A&#9839; minor';
$string['dnminor'] = 'D minor';
$string['gnminor'] = 'G minor';
$string['cnminor'] = 'C minor';
$string['fnminor'] = 'F minor';
$string['bbminor'] = 'B&#9837; minor';
$string['ebminor'] = 'E&#9837; minor';
$string['abminor'] = 'A&#9837; minor';

// Interval direction options.
$string['dirasc'] = 'Above the given note';
$string['dirdesc'] = 'Below the given note';

// Interval qualities.
$string['qualitymaj'] = 'Major';
$string['qualitymin'] = 'Minor';
$string['qualityper'] = 'Perfect';
$string['qualityaug'] = 'Augmented';
$string['qualitydim'] = 'Diminished';
$string['major'] = 'Major';
$string['minor'] = 'Minor';
$string['perfect'] = 'Perfect';
$string['augmented'] = 'Augmented';
$string['diminished'] = 'Diminished';

// Interval sizes.
$string['size2'] = '2nd';
$string['size3'] = '3rd';
$string['size4'] = '4th';
$string['size5'] = '5th';
$string['size6'] = '6th';
$string['size7'] = '7th';
$string['size8'] = '8ve';
$string['size9'] = '9th';
$string['size10'] = '10th';
$string['size11'] = '11th';
$string['size12'] = '12th';
$string['size13'] = '13th';

// Intervals.
$string['dim2'] = 'Diminished 2nd';
$string['min2'] = 'Minor 2nd';
$string['maj2'] = 'Major 2nd';
$string['aug2'] = 'Augmented 2nd';

$string['dim3'] = 'Diminished 3rd';
$string['min3'] = 'Minor 3rd';
$string['maj3'] = 'Major 3rd';
$string['aug3'] = 'Augmented 3rd';

$string['dim4'] = 'Diminished 4th';
$string['per4'] = 'Perfect 4th';
$string['aug4'] = 'Augmented 4th';

$string['dim5'] = 'Diminished 5th ';
$string['per5'] = 'Perfect 5th';
$string['aug5'] = 'Augmented 5th';

$string['dim6'] = 'Diminished 6th';
$string['min6'] = 'Minor 6th';
$string['maj6'] = 'Major 6th';
$string['aug6'] = 'Augmented 6th';

$string['dim7'] = 'Diminished 7th';
$string['min7'] = 'Minor 7th';
$string['maj7'] = 'Major 7th';
$string['aug7'] = 'Augmented 7th';

$string['dim8'] = 'Diminished octave';
$string['per8'] = 'Perfect octave';
$string['aug8'] = 'Augmented octave';

$string['dim9'] = 'Diminished 9th';
$string['min9'] = 'Minor 9th';
$string['maj9'] = 'Major 9th';
$string['aug9'] = 'Augmented 9th';

$string['dim10'] = 'Diminished 10th';
$string['min10'] = 'Minor 10th';
$string['maj10'] = 'Major 10th';
$string['aug10'] = 'Augmented 10th';

$string['dim11'] = 'Diminished 11th';
$string['per11'] = 'Perfect 11th';
$string['aug11'] = 'Augmented 11th';

$string['dim12'] = 'Diminished 12th';
$string['per12'] = 'Perfect 12th';
$string['aug12'] = 'Augmented 12th';

$string['dim13'] = 'Diminished 13th';
$string['min13'] = 'Minor 13th';
$string['maj13'] = 'Major 13th';
$string['aug13'] = 'Augmented 13th';

// Scale types.
$string['scaletype'] = 'Scale type';
$string['scaletype_major'] = 'Major';
$string['scaletype_natural'] = 'Natural minor';
$string['scaletype_harmonic'] = 'Harmonic minor';
$string['scaletype_melodic'] = 'Melodic minor';

// Harmonic function types.
$string['hftype_diatonictriad'] = 'Diatonic triad';
$string['hftype_dom7th'] = 'Dominant seventh';
$string['hftype_nondom7th'] = 'Nondominant seventh';
$string['hftype_leadingtone7thhalfdim'] = 'Leading tone seventh (half diminished)';
$string['hftype_leadingtone7thfullydim'] = 'Leading tone seventh (fully diminished)';
$string['hftype_secdomtriad'] = 'Secondary dominant (triad)';
$string['hftype_secdom7th'] = 'Secondary dominant (seventh)';
$string['hftype_secnondomtriad'] = 'Secondary nondominant (triad)';
$string['hftype_secnondom7th'] = 'Secondary nondominant (seventh)';
$string['hftype_seclttriad'] = 'Secondary leading tone (triad)';
$string['hftype_seclthalfdim'] = 'Secondary leading tone 7th (half diminished)';
$string['hftype_secltfullydim'] = 'Secondary leading tone 7th (fully diminished)';
$string['hftype_neapolitan'] = 'Neapolitan';
$string['hftype_aug6th'] = 'Augmented 6th';
$string['hftype_extendeddom'] = 'Extended dominant (9, 11 or 13)';

// Edit form validation.
$string['validation_noaccidentalsselected'] = 'Select at least one accidental.';
$string['validation_noteoutsidestaff'] = "This note's register doesn't fit within the staff
 in the specified clef.";
$string['validation_noteoutsidekeyboard'] = 'This note is outside the range of the piano keyboard.';
$string['validation_samestaticandgivennote'] = 'The given note and the answer cannot correspond to the same key on the keyboard.';
$string['validation_qualitymismatch'] = 'This combination of interval size and quality is invalid.';
$string['validation_harmonicfunctionnotsupported'] = 'This harmonic function is not supported or is invalid.';
$string['validation_harmonicfunctiontypenotselected'] = 'The function type for the specified harmonic function must be selected.';
$string['validation_invalidchordquality'] = 'This type of chord cannot be built on the specified root.';
$string['validation_invalidinterval_above'] = 'This interval cannot be written above the given note.';
$string['validation_invalidinterval_below'] = 'This interval cannot be written below the given note.';
$string['validation_intervaloutsidestaff'] = "The given note's register produces an interval that
 doesn't fit within the staff in the given clef.";
$string['validation_interval_novalidcombo'] = 'The selected possible qualities and sizes do not
 produce at least one valid interval.';
$string['validation_scale_invalidtonic'] = 'Invalid tonic for the specified type of scale.';
$string['validation_scaleoutsidestaff'] = "The given tonic's register produces a scale that doesn't
 fit within the staff in the given clef.";
$string['validation_possiblescaletypenotselected'] = 'The scale type for the specified type of scale must be selected.';
$string['validation_possiblescaletypesnotselected_random'] = 'The possible scale types in the response
 must include all possible scale types in the question.';

// Question rendering.
$string['correctansweris'] = 'The correct answer is:';
$string['correctansweris_morethanone'] = 'One possible correct answer is:';
$string['javascriptrequired'] = 'This text is to be replaced by a graphical user
 interface, which requires Javascript to be enabled in your browser.';
$string['selectanoption'] = '[No secondary tonic]';
$string['selectanoption'] = 'Select';
$string['selectakey'] = 'Select a key';
$string['selectasize'] = 'Select a size';
$string['selectaquality'] = 'Select a quality';
$string['trebleclef'] = 'Treble clef';
$string['bassclef'] = 'Bass clef';
$string['altoclef'] = 'Alto clef';
$string['tenorclef'] = 'Tenor clef';

// Question text and help button.
$string['questiontext_note_write'] = 'Enter the following note';
$string['questiontext_note_identify'] = 'Identify the following note';
$string['questiontext_keyboard_input'] = 'Enter the following note on the keyboard';
$string['questiontext_keysignature_write'] = 'Enter the following key signature';
$string['questiontext_keysignature_identify_major'] = 'Determine the major key represented by the
 following key signature';
$string['questiontext_keysignature_identify_minor'] = 'Determine the minor key represented by the
 following key signature';
$string['questiontext_interval_write_above'] = 'Enter the following interval <b>above</b> the given note';
$string['questiontext_interval_write_below'] = 'Enter the following interval <b>below</b> the given note';
$string['questiontext_interval_identify'] = 'Identify the following interval';
$string['questiontext_scale_write'] = 'Write the following scale in ascending direction';
$string['questiontext_scale_write_melodic'] = 'Write the following scale in both ascending and
     descending directions';
$string['questiontext_scale_identify'] = 'Identify the following scale';
$string['questiontext_chordquality_write'] = 'Enter the following chord';
$string['questiontext_chordquality_identify'] = 'Identify the root and quality of the following chord';
$string['questiontext_harmonicfunction_write'] = 'Enter the following harmonic function';
$string['questiontext_harmonicfunction_identify'] = 'Identify the following harmonic function';

$string['acc_n'] = '&#9838;';
$string['acc_sharp'] = '&#9839;';
$string['acc_x'] = 'x';
$string['acc_b'] = '&#9837;';
$string['acc_bb'] = '&#9837;&#9837;';

$string['chordquality_write_questionastext'] = 'Chord quality answer entry';
$string['chordquality_write_questionastext_help'] = '<p>Enter a comma-separated list of notes,
  without spaces, using the following syntax:</p><p>[Uppercase letter name][Accidental
  ("n" = natural, "#" = sharp, "b" = flat, "x" = double-sharp, "bb" = double-flat)]4, ... </p>
 <p>Random example: <b>answer=>Cn4,En4,G#4</b></p>';
$string['chordquality_write_questionasui'] = 'Harmonic function answer entry';
$string['chordquality_write_questionasui_help'] = '<p>Enter notes by clicking on the staff, after selecting
 the type of accidental in the right-hand toolbar. To delete a note, click on it again.</p>';
$string['note_write_questionastext'] = 'Note answer entry';
$string['harmonicfunction_write_questionastext'] = 'Harmonic function answer entry';
$string['harmonicfunction_write_questionastext_help'] = '<p>Enter a comma-separated list of notes,
  without spaces, using the following syntax:</p><p>[Uppercase letter name][Accidental
  ("n" = natural, "#" = sharp, "b" = flat, "x" = double-sharp, "bb" = double-flat)]4, ... </p>
 <p>Random example: <b>answer=>Cn4,En4,G#4</b></p>';
$string['harmonicfunction_write_questionasui'] = 'Harmonic function answer entry';
$string['harmonicfunction_write_questionasui_help'] = '<p>Enter notes by clicking on the staff, after selecting
 the type of accidental in the right-hand toolbar. To delete a note, click on it again.</p>';
$string['note_write_questionastext'] = 'Note answer entry';
$string['note_write_questionastext_help'] = '<p>Enter the response note, without spaces, using
 the following syntax:</p><p>[Uppercase letter name] [Accidental ("n" = natural, "#" = sharp,
 "b" = flat, "x" = double-sharp, "bb" = double-flat)] [Register (a digit between 1 and 6, following
 the scientific pitch notation)]</p><p>Examples:
 </p><ul><li><b>Gn5</b></li><li><b>A#4</b></li><li><b>Ebb3</b></li></ul>';
$string['note_write_questionasui'] = 'Note answer entry';
$string['note_write_questionasui_help'] = '<p>Enter the note by clicking on the staff, after
 selecting the type of accidental in the right-hand toolbar. To delete the note, click on it again.</p>';
$string['keyboard_input_questionasui'] = 'Keyboard input answer entry';
$string['keyboard_input_questionasui_help'] = '<p>Enter notes by clicking on the keyboard. To delete a note, click on it again.</p>';
$string['keysignature_write_questionastext'] = 'Key signature answer entry';
$string['keysignature_write_questionastext_help'] = '<p>Enter a comma-separated list of accidentals
 (between 1 and 7 of them), without spaces, using the following syntax:</p><p>[Uppercase letter name]
 [Accidental ("#" = sharp, "b" = flat)] [Register (a digit between 2 and 5, following the scientific
 pitch notation)], ... </p><p>Example: <b>A#4,F#4,G#4</b></p>';
$string['keysignature_write_questionasui'] = 'Key signature answer entry';
$string['keysignature_write_questionasui_help'] = '<p>Enter accidentals by clicking on the staff,
 after selecting the type of accidental in the right-hand toolbar. To delete an accidental, click on
 it again.</p>';
$string['interval_write_questionastext'] = 'Interval answer entry';
$string['interval_write_questionastext_help'] = '<p>Enter the response note, without spaces, using
 the following syntax:</p><p>[Uppercase letter name] [Accidental ("n" = natural, "#" = sharp,
 "b" = flat, "x" = double-sharp, "bb" = double-flat)] [Register (a digit between 1 and 6, following
 the scientific pitch notation)]</p><p>Examples:
 </p><ul><li><b>Gn5</b></li><li><b>A#4</b></li><li><b>Ebb3</b></li></ul>';
$string['interval_write_questionasui'] = 'Interval answer entry';
$string['interval_write_questionasui_help'] = '<p>Enter the note by clicking on the staff, after
 selecting the type of accidental in the right-hand toolbar. To delete the note, click on it again.</p>';
$string['scale_write_questionastext'] = 'Scale answer entry';
$string['scale_write_questionastext_help'] = '<p>Enter a comma-separated list of notes, including
 the specified tonic, without spaces, using the following syntax:</p><p>[Uppercase letter name]
 [Accidental ("n" = natural, "#" = sharp, "b" = flat, "x" = double-sharp, "bb" = double-flat)]
 [Register (a digit between 2 and 6, following the scientific pitch notation)], ... </p>
 <p>Random example: <b>Tonic = An4 answer=>An4,Bb4,C#5,D#5,E#5,F#5,G#5,An5</b></p>';
$string['scale_write_questionasui'] = 'Scale answer entry';
$string['scale_write_questionasui_help'] = '<p>Enter notes by clicking on the staff, after selecting
 the type of accidental in the right-hand toolbar. To delete a note, click on it again.</p>
 <p>Note that accidentals carry over to subsequent notes.</p>';
$string['emptykeysignature'] = 'Empty key signature';

// Question answer validation.
$string['validationerror_chordquality_identify'] = 'Incomplete answer. The letter, accidental and chord quality must be selected.';
$string['validationerror_notewrite_twonotesingrandstaff'] = 'Two notes were entered. Please enter only one note.';
$string['validationerror_note_identify'] = 'Incomplete answer. The letter name, accidental
 and register must be selected.';
$string['validationerror_note_identify_ltr_acc'] = 'Incomplete answer. Both the letter name and accidental
 must be selected.';
$string['validationerror_note_identify_ltr_reg'] = 'Incomplete answer. Both the letter name and register
 must be selected.';
$string['validationerror_empty'] = 'No answer was provided.';
$string['validationerror_incompletechordquality'] = 'Incomplete answer. Number of notes in this chord';
$string['validationerror_harmonicfunction_identify'] = 'Incomplete answer. All dropdown menus must be selected.';
$string['validationerror_incompleteharmonicfunction'] = 'Incomplete answer. Number of notes in this harmonic function';
$string['validationerror_interval_identify'] = 'Incomplete answer. Both the quality and the size
 must be selected.';
$string['validationerror_invalidsyntax'] = 'Invalid answer syntax.';
$string['validationerror_scale_incomplete'] = 'Incomplete answer. A total of 8 notes is required,
 including the given tonic.';
$string['validationerror_scale_incomplete_melodic'] = 'Incomplete answer. A total of 15 notes is
 required, including the given tonic.';
$string['validationerror_scale_identify'] = 'Incomplete answer. All dropdown menus must be selected.';
$string['validationerror_whitespace'] = 'Invalid answer syntax: remove all spaces from your answer.';

// Privacy.
$string['privacy:metadata'] = 'The Music question type plugin stores how often a student played an exercise and, with the student\'s consent, audio recordings made in Playback and check.';
$string['privacy:metadata:soundfonts'] = 'When no local soundfonts are installed, the browser loads instrument sounds from the abcjs soundfont website (paulrosen.github.io).';
$string['privacy:metadata:soundfonts:ipaddress'] = 'The IP address of the student\'s browser is visible to the website that serves the sounds.';

// Solfege (ritme/melodie) subtypes.
$string['qtype_solfege-rhythm'] = 'Solfege: rhythm (teacher enters)';
$string['qtype_solfege-rhythm-random'] = 'Solfege: rhythm (random)';
$string['qtype_solfege-melody'] = 'Solfege: melody (teacher enters)';
$string['qtype_solfege-melody-random'] = 'Solfege: melody (random)';
$string['qtype_music_strategy_solfege_allornothing'] = 'All or nothing';

$string['questiontext_solfege_rhythm'] = 'Listen to the rhythm and enter it.';
$string['questiontext_solfege_melody'] = 'Listen to the melody and enter it.';
$string['validationerror_solfege_incomplete'] = 'Incomplete answer. Fill in all measures completely.';

$string['solfege_exercise'] = 'Exercise:';
$string['solfege_youranswer'] = 'Your answer:';
$string['solfege_correctanswer'] = 'The correct answer is:';
$string['solfege_play'] = 'Play';
$string['solfege_stop'] = 'Stop';
$string['solfege_playanswer'] = 'Play my answer';
$string['solfege_noaudio'] = 'Your browser does not support audio playback.';
$string['solfege_btn_note'] = 'Note';
$string['solfege_btn_rest'] = 'Rest';
$string['solfege_btn_dot'] = 'Dot (on/off, key .)';
$string['solfege_btn_tie'] = 'Tie';
$string['solfege_btn_delete'] = 'Delete last note';
$string['solfege_btn_clear'] = 'Clear all';

$string['solfege_timesignature'] = 'Time signature';
$string['solfege_beatgrouping'] = 'Beat grouping';
$string['solfege_beatgrouping_default'] = 'Default';
$string['solfege_measuresperline'] = 'measures per line';
$string['solfege_measuresperline_help'] = 'After this many measures the notation continues on a new line. With more than one line the measure number is shown above the first measure of each line; if all measures fit on one line, every measure is numbered. The default is 4.';
$string['solfege_firstbar'] = 'Measure numbers start at';
$string['solfege_firstbar_help'] = 'The number shown above the first measure; the following measures continue counting from it. The default is 1. Useful when the student fills in an excerpt from the middle of a piece.';
$string['solfege_pickup'] = 'Pickup measure';
$string['solfege_pickup_help'] = 'A pickup (anacrusis) is a short first measure: the piece does not begin on the first beat. Use the buttons to enter how long the pickup is (for example one quarter note or rest in 4/4); only the total length counts, what exactly you enter does not matter. The pickup is not counted in "Number of measures" and has no measure number: number 1 is shown above the first full measure. During the count-in a full measure is heard first, then the beats of the pickup measure that are not used (softer and lower), and then the music. When grading, the pickup counts in proportion to its length. Leave the bar empty if there is no pickup.';
$string['solfege_showpickup'] = 'Add a pickup measure';
$string['solfege_pickupend'] = 'Also contains the end of the piece: the last measure is shorter (pickup and last measure together form one measure)';
$string['solfege_report_item_pickup'] = 'pickup';
$string['solfege_beatgrouping_help'] = 'Determines how the bar is divided into groups of 2 and 3 beats (quarter or eighth notes), for example 2 + 2 + 3 or 3 + 2 + 2 in 7/8. It decides how notes are beamed in the notation, where the accents of the click and the count-in fall, and what a "beat" is when grading per beat. Only available for time signatures without a fixed grouping. The default is 2 + 3 in 5/8 and 2 + 2 + 3 in 7/8.';
$string['solfege_measurecount'] = 'Number of measures';
$string['solfege_tempo'] = 'Tempo (quarter notes per minute)';
$string['solfege_tempo_help'] = 'Playback speed in quarter notes per minute (30-240).';
$string['solfege_key'] = 'Key';
$string['solfege_abcbody'] = 'Measures (ABC notation)';
$string['solfege_abcbody_help'] = 'Fill in the measures with the buttons below, or type ABC notation directly with unit length 1/32, e.g. <code>B8 B8 B16 | B32 |</code> for a rhythm or <code>C8 D8 E16 | G32 |</code> for a melody. <code>z</code> is a rest, <code>-</code> after a note is a tie. Every measure must be filled completely. A tuplet is written as <code>(p:q:r</code> before the notes: p notes in the time of q, r notes long. A triplet of three eighths is <code>(3:2:3 B4 B4 B4</code>, a duplet in 6/8 <code>(2:3:2 B4 B4</code>, a quintuplet of sixteenths <code>(5:4:5 B2 B2 B2 B2 B2</code>. The notes inside have their normal written value; the group counts as a whole in the measure. A tuplet cannot cross a barline.';
$string['solfege_editor'] = 'Enter measures';
$string['solfege_durations'] = 'Possible note values';
$string['solfege_allowrests'] = 'Include rests';
$string['solfege_restprobability'] = 'Chance of a rest (%)';
$string['solfege_pitchlow'] = 'Lowest note';
$string['solfege_pitchhigh'] = 'Highest note';
$string['solfege_maxstep'] = 'Maximum step between notes (scale steps)';

$string['solfege_dur_32'] = 'Whole note';
$string['solfege_dur_24'] = 'Dotted half note';
$string['solfege_dur_16'] = 'Half note';
$string['solfege_dur_12'] = 'Dotted quarter note';
$string['solfege_dur_8'] = 'Quarter note';
$string['solfege_dur_6'] = 'Dotted eighth note';
$string['solfege_dur_4'] = 'Eighth note';
$string['solfege_dur_3'] = 'Dotted sixteenth note';
$string['solfege_dur_2'] = 'Sixteenth note';
$string['solfege_dur_1'] = 'Thirty-second note';

$string['validation_solfege_emptybody'] = 'Enter at least one note or rest.';
$string['validation_solfege_wronglength'] = 'The measures are not completely filled: the total length does not match the number of measures and time signature (exercise: {$a->got}, expected: {$a->expected}, in 32nd notes).';
$string['validation_solfege_nodurations'] = 'Select at least one note value.';
$string['validation_solfege_nodurationfits'] = 'None of the selected note values fit in the chosen time signature.';
$string['validation_solfege_restprobability'] = 'Enter a number between 0 and 100.';
$string['validation_solfege_tempo'] = 'Enter a tempo between 30 and 240.';

$string['solfege_loading'] = 'Loading sounds...';
$string['solfege_error'] = 'Playback failed';
$string['solfege_nosynth'] = 'The audio component (abcjs synth) is not available on this page.';

$string['solfege_restdurations'] = 'Possible rest values';
$string['validation_solfege_norestdurations'] = 'Select at least one rest value when rests are allowed.';

$string['solfege_rest_32'] = 'Whole rest';
$string['solfege_rest_24'] = 'Dotted half rest';
$string['solfege_rest_16'] = 'Half rest';
$string['solfege_rest_12'] = 'Dotted quarter rest';
$string['solfege_rest_8'] = 'Quarter rest';
$string['solfege_rest_6'] = 'Dotted eighth rest';
$string['solfege_rest_4'] = 'Eighth rest';
$string['solfege_rest_3'] = 'Dotted sixteenth rest';
$string['solfege_rest_2'] = 'Sixteenth rest';
$string['solfege_rest_1'] = 'Thirty-second rest';

$string['solfege_maxplays_exercise'] = 'Maximum plays of the exercise';
$string['solfege_maxplays_exercise_help'] = '<p>How often the student may play the exercise: unlimited or a fixed number of times.</p>
<p><b>Not allowed</b> hides the play button for the exercise completely. Use this when you present the exercise yourself in the question text, for example with your own audio or video file, an image or another medium. The student then only enters the answer. This is only available for fixed questions (not the random variants), because a random exercise differs per student and so cannot be a fixed medium in the question text.</p>';
$string['solfege_wrong_legend'] = 'Notes and rests in red are not correct.';
$string['solfege_swing'] = 'Swing';
$string['solfege_swing_help'] = '<p>Only the teacher can set swing. The notation, the answer and the grading do not change; only the playback sounds swung.</p>
<p>With swing, every pair of equal notes that starts on a beat of the subdivision is played long-short. The percentage is the part of that subdivision that the first note lasts: 50% is straight, 67% is triplet feel (2:1) and 75% is dotted (3:1).</p>
<p>In time signatures with quarter or half notes as denominator (such as 4/4, 3/4, 5/4, 2/2 and 3/2), two eighth notes on a quarter-note beat swing. In time signatures with eighth notes (such as 3/8, 6/8, 7/8, 9/8 and 12/8), two sixteenth notes on an eighth note swing. Tied notes stay straight.</p>';
$string['solfege_swing_none'] = 'No swing (straight)';
$string['solfege_swing_55'] = 'Light swing (55%)';
$string['solfege_swing_60'] = 'Medium swing (60%)';
$string['solfege_swing_67'] = 'Triplet swing (67%, 2:1)';
$string['solfege_swing_75'] = 'Heavy swing (75%, 3:1)';
$string['solfege_imp_title'] = 'Import from MuseScore, MusicXML or MIDI';
$string['solfege_imp_hint'] = 'Choose a MuseScore file (.mscz), a MusicXML file (.musicxml, .xml or .mxl) or a MIDI file (.mid). The first staff is converted (first voice; the highest note of a chord). Time signature, key, tempo, number of measures and keyboard range are filled in. You can adjust everything afterwards.';
$string['solfege_imp_first'] = 'Start at measure';
$string['solfege_imp_count'] = 'Number of measures (empty = all, maximum 16)';
$string['solfege_imp_done'] = 'Imported: %a measures (%b). Check the measures above and adjust if needed.';
$string['solfege_imp_e_read'] = 'The file could not be read.';
$string['solfege_imp_e_xml'] = 'This is not a valid MusicXML file.';
$string['solfege_imp_e_midi'] = 'This is not a (supported) MIDI file.';
$string['solfege_imp_e_nonotes'] = 'The MIDI file contains no notes.';
$string['solfege_imp_e_zip'] = 'The .mxl file could not be unpacked. Export it as .musicxml (uncompressed).';
$string['solfege_imp_e_nomeasures'] = 'There are no measures from this measure on.';
$string['solfege_imp_e_generic'] = 'The file could not be converted.';
$string['solfege_imp_w_parts'] = 'The file has several parts or staves; only the first was used.';
$string['solfege_imp_w_voices'] = 'There are several voices or staves; only the first voice was used.';
$string['solfege_imp_w_chords'] = 'Chords or simultaneous notes: only the highest note was used.';
$string['solfege_imp_w_tuplet'] = 'A tuplet could not be imported exactly (unusual note values or a position that does not fit in the bar); the lengths were rounded.';
$string['solfege_imp_w_rounded'] = 'Some lengths could not be written exactly and were rounded to a 32nd note.';
$string['solfege_imp_w_tracks'] = 'The MIDI file has several tracks with notes; only the track with the most notes was used.';
$string['solfege_imp_w_overlap'] = 'Overlapping notes were cut short.';
$string['solfege_imp_w_pickup'] = 'The first measure is a pickup of %a/32 (see "Add a pickup measure") and was imported as a pickup; "Number of measures" counts full measures only.';
$string['solfege_imp_w_accidentals'] = 'The piece contains sharps or flats outside the key; "Allow sharps and flats in the answer" has therefore been ticked.';
$string['solfege_imp_w_pickupend'] = 'The last measure is shorter and together with the pickup forms one measure: "Also contains the end of the piece" is ticked.';
$string['solfege_imp_w_measurelen'] = 'Measure %a did not have the right length (for example a pickup) and was adjusted.';
$string['solfege_imp_w_meter'] = 'The time signature %a cannot be chosen in the plugin; please choose one yourself.';
$string['solfege_imp_w_keychange'] = 'The key changes in the file: the changes were taken over in "Add modulation" (%a).';
$string['solfege_imp_w_tempochange'] = 'The tempo changes in the file: the changes were taken over in "Add tempo changes" (quarter notes per minute; %a).';
$string['solfege_imp_w_meterchange'] = 'The time signature changes in the file: the changes were taken over in "Add meter changes" (%a).';
$string['solfege_imp_w_key'] = 'This key cannot be chosen; key C was used and the accidentals are written at the notes.';
$string['solfege_imp_w_toomany'] = 'There are at most %a measures per question; the rest was left out.';
$string['solfege_imp_w_cut'] = 'The file has %b measures; the first %a were used. Use "Start at measure" to pick another part.';
$string['solfege_imp_w_doubleacc'] = 'There are double sharps or double flats; please check those notes.';
$string['solfege_imp_w_range'] = 'Some notes are outside the range of the keyboard (C3 to C6).';
$string['solfege_imp_w_nonotes'] = 'No notes were found in this part.';
$string['solfege_imp_w_tempo'] = 'The tempo (%a) is outside 30-240 and was adjusted.';
$string['solfege_imp_oct_label'] = 'Move melody:';
$string['solfege_imp_oct_up'] = 'Octave up';
$string['solfege_imp_oct_down'] = 'Octave down';
$string['solfege_imp_oct_range'] = 'Not possible: a note would be outside the range of the keyboard (C3 to C6).';
$string['solfege_gaps'] = 'Make a fill-in exercise of the question';
$string['solfege_gaps_help'] = 'Want the student to fill in only part of the measures? Enter all measures above, then click the notes or rests in the staff below that the student has to fill in (or choose a whole measure). Selected parts are blue. The student sees the other notes and fills in only the blue parts; any note value may be used as long as the gap is filled exactly. With grading per measure or per beat only the measures or beats containing a gap count. If you select nothing the question works as always: the student enters all measures.';
$string['solfege_gapsplay'] = 'What does the student hear?';
$string['solfege_gapsplay_help'] = 'Only relevant with gaps. With "the complete example" the whole exercise sounds, including the parts the student has to fill in (fill in by ear). With "only the visible parts" the gaps sound as silence (fill in by reasoning or reading).';
$string['solfege_gapsplay_full'] = 'The complete example (fill in by ear)';
$string['solfege_gapsplay_visible'] = 'Only the visible parts (gaps are silent)';
$string['solfege_gaps_legend'] = 'Black is given. Grey rests are places you still have to fill in. Blue is what you entered.';
$string['solfege_btn_overwrite'] = 'Overwrite: the clicked note is replaced (click to switch to insert)';
$string['solfege_btn_insert'] = 'Insert: the clicked note moves to the right (click to switch to overwrite)';
$string['solfege_inputmode'] = 'Selecting notes, overwriting and inserting';
$string['solfege_inputmode_help'] = 'Click a note, rest or grey rest in your answer to continue from there: the note turns orange. What you enter next, and the delete, dot and tie buttons, apply to that note. Click the same note again or an empty spot to continue at the end.

There are two ways of entering:
* Overwrite (default): the new note replaces the clicked note. A shorter note leaves a rest behind; a longer note also replaces the notes after it.
* Insert: the new note takes the place of the clicked note, and the clicked note and everything after it move to the right. With Delete note the note disappears and the rest moves to the left.

Hold Shift to use the other way temporarily. On a tablet or phone use the button with the arrow next to Clear all: blue (pressed) means insert.';
$string['solfege_showupload'] = 'Show music file upload';
$string['solfege_showabc'] = 'Show ABC notation';
$string['solfege_tupletprobability'] = 'Chance of a tuplet (%)';
$string['solfege_tupletprobability_help'] = 'The chance (0-100) that the computer places a tuplet at a position in the bar instead of a plain note or rest. Only tuplets that fit in the bar are used; they start at a multiple of their own length (a triplet over a quarter starts on a beat). The tuplets come from the list above; if none are selected, all tuplets are possible. The student can enter every allowed tuplet.';
$string['solfege_rhythm_group'] = 'Rhythm';
$string['solfege_tuplets'] = 'Allow tuplets';
$string['solfege_tuplets_help'] = 'Lets the student enter tuplets (triplets, duplets, quadruplets, quintuplets, sextuplets and septuplets) themselves. A row "Tuplet" appears below the rest buttons. If the correct answer already contains tuplets, the student can only enter them when this option is on.';
$string['solfege_tupletlist'] = 'Possible tuplets';
$string['solfege_tupletlist_help'] = 'Which tuplets the student may choose. Each line gives the number of notes, their value and the time the tuplet fills. Select nothing to allow all of them. A tuplet can only be placed where it fits in the measure.';
$string['solfege_tupopt_3_2_8'] = 'Triplet: 3 eighths instead of 2 (over a quarter)';
$string['solfege_tupopt_3_2_16'] = 'Triplet: 3 quarters instead of 2 (over a half)';
$string['solfege_tupopt_3_2_4'] = 'Triplet: 3 sixteenths instead of 2 (over an eighth)';
$string['solfege_tupopt_2_3_12'] = 'Duplet: 2 eighths instead of 3 (over a dotted quarter)';
$string['solfege_tupopt_4_3_12'] = 'Quadruplet: 4 eighths instead of 3 (over a dotted quarter)';
$string['solfege_tupopt_5_4_8'] = 'Quintuplet: 5 sixteenths instead of 4 (over a quarter)';
$string['solfege_tupopt_6_4_8'] = 'Sextuplet: 6 sixteenths instead of 4 (over a quarter)';
$string['solfege_tupopt_7_4_8'] = 'Septuplet: 7 sixteenths instead of 4 (over a quarter)';
$string['solfege_tupopt_7_4_16'] = 'Septuplet: 7 eighths instead of 4 (over a half)';
$string['solfege_tupopt_5_4_16'] = 'Quintuplet: 5 eighths instead of 4 (over a half)';
$string['solfege_tupopt_6_4_16'] = 'Sextuplet: 6 eighths instead of 4 (over a half)';
$string['solfege_tupopt_3_2_32'] = 'Triplet: 3 halves instead of 2 (over a whole)';
$string['solfege_tup_label'] = 'Tuplet: over';
$string['solfege_tup_3_2'] = 'Triplet';
$string['solfege_tup_2_3'] = 'Duplet';
$string['solfege_tup_4_3'] = 'Quadruplet';
$string['solfege_tup_5_4'] = 'Quintuplet';
$string['solfege_tup_6_4'] = 'Sextuplet';
$string['solfege_tup_7_4'] = 'Septuplet';
$string['solfege_tup_span_4'] = 'eighth';
$string['solfege_tup_span_8'] = 'quarter';
$string['solfege_tup_span_12'] = 'dotted quarter';
$string['solfege_tup_span_16'] = 'half';
$string['solfege_tup_span_32'] = 'whole';
$string['solfege_tup_nofit'] = 'This tuplet does not fit here (choose another time, or a place where it fits within the measure).';
$string['solfege_gapsui_title'] = 'Click the notes or rests the student has to fill in';
$string['solfege_gapsui_hint'] = 'Blue = gap for the student. Click again to deselect.';
$string['solfege_gapsui_measure'] = 'Measure %a';
$string['solfege_gapsui_pickup'] = 'Pickup';
$string['solfege_gapsui_clear'] = 'Select nothing';
$string['solfege_gapsui_count'] = 'Gaps: %a';
$string['solfege_gapsui_none'] = 'No gaps: the student enters all measures.';
$string['solfege_gapsui_nobody'] = 'Enter measures first to be able to choose gaps.';
$string['accidentals-allowed'] = 'Allowed accidentals';
$string['accidentals-allowed_help'] = 'Choose which accidentals you use. Only the ticked accidentals can be chosen below at "Note", and only these accidentals are visible to the student in the input field (in the toolbar for Write note, in the drop-down for Identify note). The natural sign is always available. A question without a saved choice (from before this option) keeps showing all accidentals.';
$string['validation_accidentalnotallowed'] = 'The accidental of the note is not ticked among the allowed accidentals.';
$string['solfege_maxplays_answer'] = 'Maximum plays of the student answer';
$string['solfege_unlimited'] = 'Unlimited';
$string['solfege_notallowed'] = 'Not allowed';
$string['solfege_playsleft'] = '{$a->left} of {$a->max} plays left';
$string['solfege_playsnone'] = 'Maximum number of plays used ({$a->max}).';

$string['task_cleanup_plays'] = 'Remove old solfege play counters';
$string['playsretentiondays'] = 'Keep play counters for (days)';
$string['playsretentiondays_desc'] = 'Counters of the maximum number of plays in solfege questions are removed this many days after their last change. A counter of an attempt that no longer exists is always removed. Enter 0 to keep counters forever. The task runs every night.';
$string['defaulttext_rhythm'] = 'Default question text: solfege rhythm';
$string['defaulttext_rhythm_random'] = 'Default question text: solfege rhythm (random)';
$string['defaulttext_melody'] = 'Default question text: solfege melody';
$string['defaulttext_melody_random'] = 'Default question text: solfege melody (random)';
$string['defaulttext_random_desc'] = 'Leave empty to use the same text as the regular variant of this question type.';
$string['defaulttext_desc'] = 'Shown in solfege questions when the teacher leaves the question text empty. A question text entered in the question itself replaces this text.';
$string['defaultcountin'] = 'Default count-in (melody and other questions)';
$string['defaultcountin_rhythm'] = 'Default count-in (rhythm questions)';
$string['defaultclick'] = 'Default accompanying click (new solfege questions)';
$string['defaultkeysound'] = 'Default: play tone on piano key (new melody questions)';
$string['defaultsound_desc'] = 'Only used as the starting value when a teacher creates a new question; saved questions keep their own setting.';
$string['defaultvolume'] = 'Default volume (0-100)';
$string['defaultvolume_desc'] = 'Starting volume of the slider for students who have not set one yet.';
$string['defaultinstrument'] = 'Default instrument (melody and other questions)';
$string['defaultinstrument_rhythm'] = 'Default instrument (rhythm questions)';
$string['defaultinstrument_desc'] = 'Preselected instrument for students who have not chosen one. Only has an effect if the instrument is offered in the question.';
$string['defaultinstrument_first'] = 'First instrument in the list';

$string['qtype_music_strategy_solfege_permeasure'] = 'Partial credit per measure';
$string['qtype_music_strategy_solfege_perbeat'] = 'Partial credit per beat';
$string['musictheory_gradingstrategy_solfege-rhythm'] = 'Grading strategy';
$string['musictheory_gradingstrategy_solfege-rhythm_help'] = '<p>The grading strategy specifies how the question will be graded.</p>
 <p><b>All or nothing</b>: full marks only if the whole answer is exactly correct.</p>
 <p><b>Partial credit per measure</b>: every measure counts equally. A measure is correct if the notes and rests in it are written exactly as in the correct answer.</p>
 <p><b>Partial credit per beat</b>: every beat counts equally. Beats follow the time signature: a quarter note in 2/4, 3/4 and 4/4, a half note in 2/2, a dotted quarter note in 6/8, 9/8 and 12/8 and an eighth note in 3/8. In 5/4, 7/4, 5/8, 7/8 and 9/8 the beats follow the chosen beat grouping. A beat is correct if the same rhythm sounds in it. A half note and two tied quarter notes sound the same and are treated as equal.</p>';
$string['musictheory_gradingstrategy_solfege-melody'] = 'Grading strategy';
$string['musictheory_gradingstrategy_solfege-melody_help'] = '<p>The grading strategy specifies how the question will be graded.</p>
 <p><b>All or nothing</b>: full marks only if the whole answer is exactly correct.</p>
 <p><b>Partial credit per measure</b>: every measure counts equally. A measure is correct if the notes (with their pitches) and rests in it are written exactly as in the correct answer.</p>
 <p><b>Partial credit per beat</b>: every beat counts equally. Beats follow the time signature: a quarter note in 2/4, 3/4 and 4/4, a half note in 2/2, a dotted quarter note in 6/8, 9/8 and 12/8 and an eighth note in 3/8. In 5/4, 7/4, 5/8, 7/8 and 9/8 the beats follow the chosen beat grouping. A beat is correct if the same rhythm and the same pitches sound in it. A half note and two tied quarter notes of the same pitch sound the same and are treated as equal.</p>';

$string['solfege_allowaccidentals'] = 'Allow sharps and flats in the answer';
$string['solfege_accidentalprobability'] = 'Chance of a note with a sharp or flat (%)';
$string['solfege_accidental'] = 'Accidental';
$string['solfege_noaccidental'] = '(none)';
$string['validation_solfege_accidentals'] = 'The measures contain sharps, flats or naturals, but these are not allowed in the answer. Tick "Allow sharps and flats in the answer" or remove them.';

$string['solfege_acc_random'] = 'Random (all sharps and flats)';
$string['solfege_accidentals'] = 'Sharps and flats that may occur';
$string['solfege_accidentals_help'] = '<p>Choose which sharps and flats may occur in a random melody. Select more than one with Ctrl (or Cmd) and a click.</p>
 <p><b>Random</b>: every note may get a sharp or a flat, compared to the key. If you select Random, the other choices are ignored.</p>
 <p>If you select specific sharps and flats, only those occur, for example F&#9839; and B&#9837;. A sharp or flat that is already in the key signature occurs as an ordinary note. Notes with a sharp or flat appear with the chance you set above, only on pitches for which a selected sharp or flat exists.</p>';
$string['validation_solfege_noaccidentals'] = 'Select at least one sharp or flat, or Random.';

$string['solfege_enharmonic'] = 'Accept enharmonically equal notes (e.g. F♯ and G♭)';

$string['solfege_accidentals_group'] = 'Accidentals';
$string['solfege_countin'] = 'Count-in before playing';
$string['solfege_countin_help'] = '<p>Plays one full measure of clicks in tempo before the exercise or the answer starts. The clicks sound like a woodblock; the first beat of the measure is slightly higher.</p>
 <p><b>Off</b>: no count-in. <b>On</b>: always. <b>On, student can switch it off</b>: students see a tick box "Count-in" next to the play buttons.</p>';
$string['solfege_countin_off'] = 'Off';
$string['solfege_countin_on'] = 'On';
$string['solfege_countin_optional'] = 'On, student can switch it off';
$string['solfege_countin_short'] = 'Count-in';
$string['solfege_click'] = 'Accompanying click while playing';
$string['solfege_click_help'] = '<p>Plays a woodblock click on every beat while the exercise (and the answer of the student) is playing. The beats follow the time signature: a quarter note in 2/4, 3/4 and 4/4, a half note in 2/2, a dotted quarter note in 6/8, 9/8 and 12/8 and an eighth note in 3/8. In 5/4, 7/4, 5/8, 7/8 and 9/8 the beats follow the chosen beat grouping.</p>';

$string['solfege_piano'] = 'Student input';
$string['solfege_pianonames'] = 'Show note names on the piano';
$string['solfege_spelling_auto'] = 'automatic';
$string['validation_solfege_range_order'] = 'The lowest note must be lower than the highest note.';
$string['validation_solfege_outofrange'] = 'The correct answer contains notes outside the range of the piano. Widen the range (lowest and highest note).';
$string['solfege_report_measures'] = '{$a->ok} of {$a->total} measures correct.';
$string['solfege_report_good'] = 'Correct: {$a}.';
$string['solfege_report_bad'] = 'Not correct: {$a}.';
$string['solfege_report_item_measure'] = 'measure {$a}';
$string['solfege_report_beats'] = '{$a->ok} of {$a->total} beats correct.';
$string['solfege_report_beats_all'] = '{$a}: all beats correct';
$string['solfege_report_beats_none'] = '{$a}: no beat correct';
$string['solfege_report_beats_some'] = '{$a->measure}: beat {$a->good} correct; beat {$a->bad} not correct';

$string['solfege_volume'] = 'Volume (music)';
$string['solfege_instruments'] = 'Instruments the student can choose';
$string['solfege_instruments_help'] = 'Select the instruments the student can choose between when playing. The list is built from the sound files in the soundfonts folder on the server (<name>-mp3.js); new files appear here automatically. Leave empty to offer all available instruments. Percussion sounds are only offered for rhythm questions.';
$string['solfege_keysound'] = 'Play the tone when a piano key is pressed';
$string['solfege_instrument'] = 'Instrument';
$string['solfege_keysound_short'] = 'Play tone when entering';
$string['entrysound'] = 'Sound bar';
$string['entrysound_desc'] = 'Show the student a sound bar: play the tone while entering, with instrument and volume.';
$string['intervalq_dim'] = 'Diminished';
$string['intervalq_min'] = 'Minor';
$string['intervalq_maj'] = 'Major';
$string['intervalq_per'] = 'Perfect';
$string['intervalq_aug'] = 'Augmented';
$string['qt_heading'] = 'Default question text per question type';
$string['qt_heading_desc'] = 'The sentence that introduces a question when the teacher leaves the question text empty. The question itself (the note, interval, ...) is added after it automatically. Leave a field empty to use the standard text.';
$string['qt_setting_desc'] = 'Leave empty for the standard text: {$a}';
$string['qt_label_note_write'] = 'Question text: Write note';
$string['qt_label_note_identify'] = 'Question text: Identify note';
$string['qt_label_keyboard_input'] = 'Question text: Note on keyboard';
$string['qt_label_keysignature_write'] = 'Question text: Write key signature';
$string['qt_label_keysignature_identify_major'] = 'Question text: Identify key signature (major)';
$string['qt_label_keysignature_identify_minor'] = 'Question text: Identify key signature (minor)';
$string['qt_label_interval_write_above'] = 'Question text: Write interval (above)';
$string['qt_label_interval_write_below'] = 'Question text: Write interval (below)';
$string['qt_label_interval_identify'] = 'Question text: Identify interval';
$string['qt_label_scale_write'] = 'Question text: Write scale';
$string['qt_label_scale_write_melodic'] = 'Question text: Write scale (melodic)';
$string['qt_label_scale_identify'] = 'Question text: Identify scale';
$string['qt_label_chordquality_write'] = 'Question text: Write chord';
$string['qt_label_chordquality_identify'] = 'Question text: Identify chord';
$string['qt_label_harmonicfunction_write'] = 'Question text: Write harmonic function';
$string['qt_label_harmonicfunction_identify'] = 'Question text: Identify harmonic function';
$string['solfege_perc_claves'] = 'Percussion: claves';
$string['solfege_perc_woodblock_high'] = 'Percussion: wood block (high)';
$string['solfege_perc_woodblock_low'] = 'Percussion: wood block (low)';
$string['solfege_perc_sidestick'] = 'Percussion: side stick';
$string['solfege_perc_cowbell'] = 'Percussion: cowbell';
$string['solfege_perc_handclap'] = 'Percussion: hand clap';
$string['solfege_perc_triangle'] = 'Percussion: triangle';

// Gekozen in twee stappen: onderwerp en variant van de vraagsoort.
$string['mqcat_solfege'] = 'Solfege';
$string['mqcat_note'] = 'Note';
$string['mqcat_piano'] = 'Piano';
$string['mqcat_keysignature'] = 'Key signature';
$string['mqcat_interval'] = 'Interval';
$string['mqcat_scale'] = 'Scale';
$string['mqcat_chordquality'] = 'Chord quality';
$string['mqcat_harmonicfunction'] = 'Harmonic function';
$string['mqvar_write'] = 'Write';
$string['mqvar_write_random'] = 'Write (random)';
$string['mqvar_identify'] = 'Identify';
$string['mqvar_identify_random'] = 'Identify (random)';
$string['mqvar_solfege_rhythm'] = 'Rhythm (teacher enters)';
$string['mqvar_solfege_rhythm_random'] = 'Rhythm (random)';
$string['mqvar_solfege_melody'] = 'Melody (teacher enters)';
$string['mqvar_solfege_melody_random'] = 'Melody (random)';

$string['qtype_playback-rhythm'] = 'Playback and check: rhythm';
$string['mqcat_playback'] = 'Playback and check';
$string['mqvar_playback_rhythm'] = 'Rhythm';
$string['questiontext_playback_rhythm'] = 'Play or clap the rhythm and record it with the microphone. You may try several times.';
$string['validationerror_playback_none'] = 'Record at least one attempt before continuing.';
$string['qtype_music_strategy_playback_score'] = 'Score from the attempts (see option below)';
$string['playback_scoring'] = 'How the score is determined';
$string['playback_scoring_help'] = 'Determines which attempt gives the final score: the last, the best, the average of all attempts or the first. An onset counts as correct when it is close enough to the right place; a constant recording delay is corrected automatically. Extra onsets cost half a point.';
$string['playback_scoring_last'] = 'Last attempt';
$string['playback_scoring_best'] = 'Best attempt';
$string['playback_scoring_average'] = 'Average of all attempts';
$string['playback_scoring_first'] = 'First attempt';
$string['playback_example'] = 'The note example is played during recording';
$string['playback_example_help'] = '<p>Plays clicks at the places where the notes belong during the recording, so the student can play along.</p><p><b>Off</b>: no example, and the student does not get this choice. <b>On</b>: the example always sounds. <b>On, student can switch it off</b>: the example sounds, but the student can switch it off.</p>';
$string['playback_headphones'] = 'I am wearing headphones (otherwise the microphone hears the example and the click)';
$string['playback_record'] = 'Record';
$string['playback_stop'] = 'Stop';
$string['playback_retry'] = 'Try again';
$string['playback_optexample'] = 'Hear example';
$string['playback_optclick'] = 'Hear metronome';
$string['playback_optcountin'] = 'Count in first';
$string['playback_sensitivity'] = 'Microphone sensitivity';
$string['playback_status_idle'] = 'Ready to record.';
$string['playback_status_calibrate'] = 'Please be quiet for a moment… (measuring background noise)';
$string['playback_status_countin'] = 'Counting in…';
$string['playback_status_play'] = 'Play now!';
$string['playback_status_check'] = 'Checking the recording…';
$string['playback_status_nomic'] = 'No access to the microphone. Allow it in the browser.';
$string['playback_status_error'] = 'Something went wrong while checking. Please try again.';
$string['playback_status_silent'] = 'Nothing was heard. Check the microphone or raise the sensitivity.';
$string['playback_attempts'] = 'Attempts';
$string['playback_attempt'] = 'Attempt';
$string['playback_score'] = 'score';
$string['playback_hits'] = '{hits} of {total} onsets correct';
$string['playback_extra'] = '{n} extra onset(s)';
$string['playback_early'] = 'too early';
$string['playback_late'] = 'too late';
$string['playback_legend'] = 'Green = correct, red = missed. On the timeline: top row = correct, bottom row = your onsets (orange = extra).';
$string['playback_needheadphones'] = 'First confirm that you are wearing headphones.';
$string['playback_level'] = 'Level';
$string['playback_testlevel'] = 'Test the level';
$string['playback_teststop'] = 'Stop test';
$string['playback_opthpf'] = 'Filter low rumble';
$string['playback_opthpf_help'] = 'Removes sound below about 120 Hz (hum, table, wind). Useful for low rumble; switch it off for very low instruments.';
$string['playback_lg_level'] = 'level';
$string['playback_lg_peak'] = 'highest peak';
$string['playback_lg_floor'] = 'background noise';
$string['playback_lg_thr'] = 'threshold (sensitivity)';
$string['playback_adv_wait'] = 'Play a few notes as in the exercise to test the level.';
$string['playback_adv_good'] = 'Good: the signal is strong enough and does not clip.';
$string['playback_adv_strong'] = 'Good and strong: you can lower the sensitivity for fewer extra onsets.';
$string['playback_adv_soft'] = 'Too soft: raise the input volume of your computer or audio interface, or sit closer to the microphone, and try again.';
$string['playback_adv_near'] = 'Almost too loud: lower the input volume a little so the signal does not clip.';
$string['playback_adv_clip'] = 'The signal clips: lower the input volume. Otherwise onsets are recognised less well.';
$string['playback_adv_noise'] = 'A lot of sound around you compared to your instrument: sit closer to the microphone or lower the sensitivity.';
$string['playback_offset'] = 'Recording delay compensated: {ms} ms';
$string['playback_noattempts'] = 'No attempts yet.';
$string['solfege_showlabels'] = 'Show note value names under the input buttons';
$string['solfege_btn_overwrite_short'] = 'Overwrite';
$string['solfege_btn_insert_short'] = 'Insert';
$string['solfege_cap_dur_32'] = 'whole';
$string['solfege_cap_dur_16'] = 'half';
$string['solfege_cap_dur_8'] = 'quarter';
$string['solfege_cap_dur_4'] = 'eighth';
$string['solfege_cap_dur_2'] = 'sixteenth';
$string['solfege_cap_dur_1'] = '32nd';
$string['solfege_cap_rest_32'] = 'whole rest';
$string['solfege_cap_rest_16'] = 'half rest';
$string['solfege_cap_rest_8'] = 'quarter rest';
$string['solfege_cap_rest_4'] = 'eighth rest';
$string['solfege_cap_rest_2'] = 'sixteenth rest';
$string['solfege_cap_rest_1'] = '32nd rest';
$string['solfege_usedonly'] = 'Show only the input buttons used in the exercise';
$string['solfege_usedonly_help'] = 'Off (default): the student sees all input buttons. On: for a fixed question only the buttons for the notes, rests, dot and tie that occur in the blanks (or in the whole exercise when there are no blanks); for a random question only the durations ticked above. Delete and overwrite/insert always stay.';
$string['playback_strict'] = 'Timing accuracy';
$string['playback_strict_help'] = 'Determines how close an onset must be to the right place. The margins (in brackets at each level) are set by the administrator. For fast notes the margin is always smaller than for slow ones. A constant recording delay is always corrected.';
$string['playback_strict_strict'] = 'Strict';
$string['playback_strict_normal'] = 'Normal';
$string['playback_strict_loose'] = 'Loose';
$string['playback_save'] = 'Keep the student\'s recordings (audio)';
$string['playback_save_help'] = '<p>If this is on, the audio of every attempt is kept on the server. The student and you can listen to the recording at that attempt. The student must give permission before the first recording.</p><p>Recordings are deleted after the number of days set by the administrator (365 days after the recording by default). The score and the onsets remain.</p>';
$string['playback_consent_default'] = 'My recording is kept and can be listened to by my teacher. The recording is deleted after {$a} days. I am 18 or older, or my parent or guardian has given permission.';
$string['playback_needconsent'] = 'First give permission for keeping the recording (tick the box above).';
$string['playback_live_count'] = 'Recognised onsets: {n}';
$string['playback_audio_title'] = 'Recording of this attempt';
$string['playback_audio_uploading'] = 'The recording is being saved…';
$string['playback_audio_failed'] = 'The recording could not be saved. The score has been kept.';
$string['audioretentiondays'] = 'Retention of recordings (days)';
$string['audioretentiondays_desc'] = 'Recordings of "Playback and check" are deleted after this number of days by a scheduled task. 0 = never delete. Default 365.';
$string['audioconsent'] = 'Consent text for recordings';
$string['audioconsent_desc'] = 'The text the student ticks before the first recording. Empty = the default text of the plugin (with the retention period).';
$string['task_cleanup_playback_audio'] = 'Delete old recordings of Playback and check';
$string['privacy:metadata:plays'] = 'The number of times a user played the exercise or their answer.';
$string['privacy:metadata:plays:userid'] = 'The user who played.';
$string['privacy:metadata:plays:usageid'] = 'The question attempt.';
$string['privacy:metadata:plays:slot'] = 'The position of the question in the attempt.';
$string['privacy:metadata:plays:kind'] = 'Exercise or answer.';
$string['privacy:metadata:plays:plays'] = 'The number of plays.';
$string['privacy:metadata:plays:timemodified'] = 'The time of the last change.';
$string['privacy:metadata:files'] = 'Audio recordings a student makes in Playback and check.';
$string['privacy:recordings'] = 'Recordings';
$string['privacy:plays'] = 'Play counters';
$string['qtype_music_strategy_playback_last'] = 'Last attempt counts';
$string['qtype_music_strategy_playback_best'] = 'Best attempt counts';
$string['qtype_music_strategy_playback_average'] = 'Average of all attempts';
$string['qtype_music_strategy_playback_first'] = 'First attempt counts';
$string['musictheory_gradingstrategy_playback-rhythm'] = 'Grading method';
$string['musictheory_gradingstrategy_playback-rhythm_help'] = '<p>Determines which attempt gives the final score.</p><p><b>Last attempt counts</b>: the last attempt decides the score.</p><p><b>Best attempt counts</b>: the attempt with the highest score counts.</p><p><b>Average of all attempts</b>: the average of all attempts.</p><p><b>First attempt counts</b>: only the first attempt counts, handy for tests.</p><p>An onset counts as correct if it falls close enough to the right place (see Timing accuracy). A constant recording delay is corrected automatically. Extra onsets cost half a point.</p>';
$string['playback_click'] = 'Metronome during the recording';
$string['playback_click_help'] = '<p>Plays a tick on every beat during the recording.</p><p><b>Off</b>: no metronome, and the student has no choice. <b>On</b>: the metronome always sounds. <b>On, student can turn it off</b>: the metronome sounds, but the student can turn it off.</p>';
$string['playback_maxattempts'] = 'Maximum number of recording attempts';
$string['playback_maxattempts_help'] = '<p>How often the student may make a recording. Attempts beyond the maximum do not count for the score.</p><p>If saving recordings is on, this maximum becomes 4 automatically (if it was still unlimited). You can change it afterwards.</p>';
$string['playback_maxattempts_unlimited'] = 'Unlimited';
$string['playback_listen_exercise'] = 'Listen to the exercise';
$string['playback_listen_answer'] = 'Listen to my recordings';
$string['playback_listen_stop'] = 'Stop';
$string['playback_withclick'] = 'with metronome';
$string['playback_instrument'] = 'Instrument';
$string['playback_plays'] = '{used} of {max} times used';
$string['playback_limit_reached'] = 'Maximum number of plays reached.';
$string['playback_attempts_limit'] = 'You have used the maximum number of attempts.';
$string['playback_attempts_left'] = 'Attempts: {used} of {max}';
$string['playback_loading_sound'] = 'Loading sound…';
$string['playback_sound_failed'] = 'The instrument could not be loaded; ticks are played instead.';
$string['playback_gaplegend'] = 'You play the blue notes yourself; the black notes are given and do not count.';
$string['qtype_playback-melody'] = 'Playback and check: melody';
$string['mqvar_playback_melody'] = 'Melody';
$string['questiontext_playback_melody'] = 'Play or sing the melody and record it with the microphone. You may try several times.';
$string['musictheory_gradingstrategy_playback-melody'] = 'Grading method';
$string['musictheory_gradingstrategy_playback-melody_help'] = '<p>Determines which attempt gives the final score.</p><p><b>Last attempt counts</b>: the last attempt determines the score.</p><p><b>Best attempt counts</b>: the attempt with the highest score counts.</p><p><b>Average of all attempts</b>: the average of all attempts.</p><p><b>First attempt counts</b>: only the first attempt counts, useful for tests.</p><p>A note counts as correct if the onset is close enough to the right place (see Timing accuracy) and the pitch is right (see Pitch accuracy). A fixed recording delay and a fixed tuning offset are corrected automatically. Extra onsets cost half a point.</p>';
$string['playback_pitchprec'] = 'Pitch accuracy';
$string['playback_pitchprec_help'] = '<p>How close the pitch must be to the right note. A fixed tuning offset (for example an instrument that is a little sharp) is corrected first, up to 40 cents.</p><p><b>Strict</b>: within 25 cents of the right note. <b>Normal</b>: within 40 cents. <b>Loose</b>: within 50 cents, so the nearest semitone.</p><p>These are starting values that have not been tested with real students. Singing and fretless string instruments vary more than instruments with fixed pitches.</p>';
$string['playback_pitchprec_strict'] = 'Strict (within {$a} cents)';
$string['playback_pitchprec_normal'] = 'Normal (within {$a} cents)';
$string['playback_pitchprec_loose'] = 'Loose (within {$a} cents)';
$string['playback_octave'] = 'Octave';
$string['playback_octave_help'] = '<p><b>Octave does not matter</b>: a note counts as correct in any octave. Useful for singing (men and women sing in a different octave) and for instruments that sound an octave higher or lower than written, such as a recorder.</p><p><b>Octave counts</b>: the note must sound in the written octave. The student chooses a transposing instrument (such as a B-flat clarinet) when recording.</p>';
$string['playback_octave_free'] = 'Octave does not matter';
$string['playback_octave_counts'] = 'Octave counts';
$string['playback_transpose'] = 'My instrument sounds';
$string['playback_transpose_0'] = 'as written';
$string['playback_transpose_m2'] = 'a major second lower (B-flat instrument)';
$string['playback_transpose_m3'] = 'a minor third lower (A instrument)';
$string['playback_transpose_m7'] = 'a fifth lower (F instrument)';
$string['playback_transpose_m9'] = 'a major sixth lower (E-flat instrument)';
$string['playback_transpose_m12'] = 'an octave lower';
$string['playback_transpose_p12'] = 'an octave higher';
$string['playback_note_heard'] = 'I hear: {note} ({cents} cents)';
$string['playback_note_none'] = 'I do not hear a clear tone yet.';
$string['playback_pitch_hits'] = 'Pitch correct: {ok} of {total}';
$string['playback_tune'] = 'Tuning {cents} cents corrected';
$string['playback_wrongpitch'] = 'played: {played}, intended: {expected}';
$string['playback_legend_melody'] = 'Top: where the notes should fall (red = not played). Bottom: what you played. Colour = pitch: green right, purple wrong (with the correct letter and the detected note struck through), grey no pitch detected, orange extra onset.';
$string['playback_not_played'] = 'not played';
$string['playback_no_tone'] = 'no pitch';
$string['playback_extra_label'] = 'extra';
$string['playback_tuner_played'] = 'Played';
$string['playback_tuner_in_exercise'] = 'In the exercise';
$string['playback_tuner_not_in'] = 'Not in the exercise';
$string['playback_tuner_range'] = 'Range: {low} to {high}';
$string['playback_tuner_octave'] = 'You are playing {n} {unit} {dir} than written.';
$string['playback_tuner_oct1'] = 'octave';
$string['playback_tuner_octn'] = 'octaves';
$string['playback_tuner_lower'] = 'lower';
$string['playback_tuner_higher'] = 'higher';
$string['playback_tuner_oct_free'] = 'This does not count as an error here.';
$string['playback_tuner_oct_counts'] = 'This counts as an error here.';
$string['playback_tuner_outside'] = 'Note: the exercise contains notes outside the range that can be detected (roughly E2 to F#6).';
$string['solfege_notenames'] = 'Note names at the notes';
$string['solfege_notenames_help'] = 'Shows the names of the notes below or above the notes in the student\'s staff, both for the notes the student enters and for the given notes. Choose the kind of name below: letters (C D E F G A B, with ♯ and ♭), fixed do (do is C) or movable do (do is the tonic of the key; in minor, la is the tonic). An empty gap in a fill-in exercise has no name, because there is no note yet. Melody only.';
$string['solfege_notenames_none'] = 'No note names at the notes';
$string['solfege_notenames_below'] = 'Note names below the notes';
$string['solfege_notenames_above'] = 'Note names above the notes';
$string['solfege_notenames_letters'] = 'Letters (C D E F G A B)';
$string['solfege_notenames_fixed'] = 'Fixed do (do re mi fa sol la si)';
$string['solfege_notenames_movable'] = 'Movable do (do = tonic)';
$string['solfege_midi_range'] = 'This note is outside the range ({lo} to {hi})';
$string['solfege_midi_nokey'] = 'This note does not fit the key; accidentals are not allowed';
$string['solfege_midi_full'] = 'All measures are full';
$string['solfege_midi_full1'] = 'The measure is full';
$string['solfege_midi_nofit'] = 'This note no longer fits in the space that is left';
$string['playback_src'] = 'Record via';
$string['playback_src_help'] = '**Microphone**: the plugin detects the notes and, for melodies, the pitch in the sound.

**MIDI keyboard**: the student plays on a connected MIDI keyboard. Timing and pitch are exact; no microphone, meter or detection is needed. This only works in Chrome, Edge and Opera. Without a keyboard, or in another browser, the student cannot record.

**MIDI keyboard if one is connected, otherwise microphone** (default for new questions): if the student has a MIDI keyboard connected (in Chrome, Edge or Opera), a choice between MIDI keyboard and microphone is shown, with the keyboard preselected. Otherwise the student records with the microphone.';
$string['playback_src_mic'] = 'Microphone';
$string['playback_src_midi'] = 'MIDI keyboard (Chrome, Edge and Opera only)';
$string['playback_src_choose'] = 'MIDI keyboard if one is connected, otherwise microphone';
$string['playback_src_label'] = 'Record via';
$string['playback_srcsel_mic'] = 'Microphone';
$string['playback_srcsel_midi'] = 'MIDI keyboard';
$string['playback_midi_found'] = 'MIDI keyboard detected: {name}';
$string['playback_midi_none'] = 'No MIDI keyboard found. Connect a keyboard and reload the page, or ask your teacher to allow the microphone.';
$string['playback_midi_unsupported'] = 'This browser does not support MIDI. Use Chrome, Edge or Opera.';
$string['playback_testkeyboard'] = 'Test your keyboard';
$string['playback_optkeys'] = 'Hear my keys through the computer';
$string['playback_midi_count'] = 'Keys played: {n}';
$string['playback_status_midi_play'] = 'Play on your keyboard.';
$string['playback_status_midi_silent'] = 'No keys were played. Check that your keyboard is connected.';
$string['playback_midi_test_hint'] = 'Play a few keys to see that they arrive.';

// Playback and check: levels Strict, Normal and Loose (admin) and recorded deviations.
$string['pbtol_heading'] = 'Playback and check: margins per level (Strict, Normal, Loose)';
$string['pbtol_heading_desc'] = 'Set how precisely a student has to play at each level. The values apply to all questions on the site, including attempts that are still being graded: changing them during a running quiz changes the grading for students who start later. The defaults are an estimate and are meant to be tuned on real recordings.';
$string['pbtol_min'] = '{$a}: smallest margin (ms)';
$string['pbtol_min_desc'] = 'A note may be at least this many milliseconds away from the right place. For fast notes the margin is always smaller than the largest share below.';
$string['pbtol_max'] = '{$a}: largest margin (ms)';
$string['pbtol_frac'] = '{$a}: largest share of the shortest distance between two notes (%)';
$string['pbtol_frac_desc'] = 'Prevents one note from matching two expected notes. Between 10 and 50 percent.';
$string['pbpitch'] = '{$a}: margin (cents)';
$string['pbstats_link'] = 'View the recorded deviations.';
$string['pbstats_title'] = 'Playback and check: recorded playing deviations';
$string['pbstats_intro'] = 'For every attempt in a quiz, how far the notes and pitches were off is recorded anonymously (no student, question name or text). Use it to tune the margins of Strict, Normal and Loose on your own students. Only notes that fell within the margin have a deviation, so with a tight margin the spread looks smaller than it is. If the 90th percentile is close to the margin, the margin is probably too tight. Teacher previews are not recorded.';
$string['pbstats_none'] = 'No deviations have been recorded yet.';
$string['pbstats_level'] = 'Level';
$string['pbstats_source'] = 'Source';
$string['pbstats_kind'] = 'Type';
$string['pbstats_rhythm'] = 'Rhythm';
$string['pbstats_melody'] = 'Melody';
$string['pbstats_mic'] = 'Microphone';
$string['pbstats_midi'] = 'MIDI';
$string['pbstats_attempts'] = 'Attempts';
$string['pbstats_missed'] = 'Notes missed';
$string['pbstats_extras'] = 'Extra notes per attempt';
$string['pbstats_med'] = 'Timing: median deviation (ms)';
$string['pbstats_p90'] = 'Timing: 90th percentile (ms)';
$string['pbstats_sd'] = 'Timing: spread per attempt (ms)';
$string['pbstats_cmed'] = 'Pitch: median (cents)';
$string['pbstats_cp90'] = 'Pitch: 90th percentile (cents)';
$string['pbstats_pbad'] = 'Pitch wrong';
$string['pbstats_setting'] = 'Margin now';
$string['pbstats_clear'] = 'Delete all recorded deviations';
$string['pbstats_cleared'] = 'The recorded deviations have been deleted.';
$string['pbstats_confirm'] = 'Are you sure you want to delete all recorded deviations?';
$string['pbstats_since'] = '{$a->n} attempts recorded, the oldest from {$a->date}.';
$string['playback_midi_latency'] = 'Estimated delay of the sound: {ms} ms.';
$string['playback_midi_latency_high'] = 'That is a lot. Use wired headphones instead of Bluetooth.';
$string['playback_share_hp_ok'] = 'Headphones: confirmed (applies to all questions in this quiz).';
$string['playback_share_hp_todo'] = 'First tick the headphones box at the top question.';
$string['playback_share_consent_ok'] = 'Permission to record audio: given (applies to all questions in this quiz).';
$string['playback_share_consent_todo'] = 'First give permission to record audio at the top question.';
$string['playback_share_change'] = 'change';
$string['playback_share_goto'] = 'go to the checkbox';
$string['privacy:metadata:consent'] = 'The recorded moment at which a user gave or withdrew permission for audio recordings in Playback and check.';
$string['privacy:metadata:consent:userid'] = 'The user who gave or withdrew permission.';
$string['privacy:metadata:consent:usageid'] = 'The quiz attempt the permission applies to.';
$string['privacy:metadata:consent:slot'] = 'The question at which the box was ticked.';
$string['privacy:metadata:consent:consenttext'] = 'The consent text the user saw at that moment.';
$string['privacy:metadata:consent:granted'] = 'Whether permission was given or withdrawn.';
$string['privacy:metadata:consent:timecreated'] = 'The time.';
$string['privacy:consent'] = 'Permission for recordings';
$string['pbtol_timing_heading'] = 'Playback and check: timing';
$string['pbtol_timing_heading_desc'] = 'How many milliseconds a note may be off from its correct place, per level.';
$string['pbpitch_heading'] = 'Playback and check: pitch';
$string['pbpitch_heading_desc'] = 'How many cents (hundredths of a semitone) a played note may deviate from the correct pitch, per level. This only applies to melody.';

// ---- Solfège: melodic polyphonic (fixed), first version (display and playback) ----
$string['qtype_solfege-poly'] = 'Solfège: multi-voice (teacher enters)';
$string['mqvar_solfege_poly'] = 'Multi-voice (teacher enters)';
$string['questiontext_solfege_poly'] = 'Look at and listen to the part.';
$string['musictheory_gradingstrategy_solfege-poly'] = 'Grading method';
$string['musictheory_gradingstrategy_solfege-poly_help'] = '<p>Not in use yet: in this first version of the multi-voice question type the student can only view and listen to the part. Entry and grading per voice follow in a later version.</p>';
$string['poly_e1note'] = 'First version: the student sees and hears the part. Student entry and grading per voice follow later, so do not use this question in a graded quiz yet.';
$string['poly_clefs'] = 'Clef per voice';
$string['poly_clefs_help'] = '<p>Comma-separated list with one clef per voice, top to bottom: <code>treble</code> or <code>bass</code>. For a piano part: <code>treble,bass</code>. Filled in automatically on import.</p>';
$string['poly_brace'] = 'Brace (piano part, two voices)';
$string['poly_abcbody'] = 'Voices (ABC)';
$string['poly_abcbody_help'] = '<p>Each voice starts with a line <code>V:1</code>, <code>V:2</code>, and so on (top to bottom), followed by the notes in the same notation as the other solfège questions (units of 1/32, for example <code>B8 B8 | B16 |</code>). Use 2 to 4 voices and make sure every voice has exactly the set number of measures. You can also import a music file with several staves.</p>';
$string['poly_preview'] = 'Preview';
$string['validation_poly_voices'] = 'Enter 2 to 4 voices, each starting with a line V:1, V:2, and so on.';
$string['validation_poly_wronglength'] = 'Voice {$a->voice} has {$a->got} units; expected {$a->expected} (number of measures times bar length).';
$string['solfege_imp_poly_hint'] = 'Choose a MuseScore file (.mscz), a MusicXML file (.musicxml, .xml or .mxl) or a MIDI file (.mid). All staves and voices (maximum 4) are converted, each voice gets its own clef; for chords the highest note is used. Time signature, key, tempo and number of measures are filled in. You can adjust everything afterwards.';
$string['solfege_imp_poly_done'] = 'Imported: %a voices, %b measures. Check the preview below and adjust where needed.';
$string['solfege_imp_poly_more'] = 'The file has more than 4 voices; only the first 4 were used.';

// ---- Multi-voice, E2: student entry ----
$string['questiontext_solfege_poly_entry'] = 'Listen to the part and enter the missing staff or staves.';
$string['poly_entry'] = 'What does the student enter?';
$string['poly_entry_help'] = '<p>The student always sees the whole score. The staff or staves he enters are empty; the others are shown as given and sound along.</p><p>With "only view and listen" the student cannot enter anything and the question always counts as correct.</p><p>With "gaps" you choose per staff, at your own moments and also parts of a measure, which notes or rests the student fills in; the rest is given. Only those places count.</p><p>The score is the average of the entered staves, each graded like an ordinary melody (according to the chosen grading method).</p>';
$string['poly_entry_top'] = 'Only the top staff';
$string['poly_entry_bottom'] = 'Only the bottom staff';
$string['poly_entry_both'] = 'All staves';
$string['poly_entry_voices'] = 'From the voice checkboxes';
$string['poly_enter'] = 'Student enters';
$string['poly_entry_none'] = 'Nothing: only view and listen';
$string['poly_entry_gaps'] = 'Gaps: the student only fills in the chosen places';
$string['poly_gaps_title'] = 'Gaps per staff';
$string['poly_gaps_voice'] = 'Staff %a';
$string['questiontext_solfege_poly_gaps'] = 'Listen to the part and fill in the gaps.';
$string['validation_poly_nogaps'] = 'Choose at least one gap (click notes or a measure in one of the staves below).';
$string['poly_active'] = 'Active staff:';
$string['poly_staff_top'] = 'top staff';
$string['poly_staff_bottom'] = 'bottom staff';
$string['poly_staff_n'] = 'staff %a';
$string['poly_switchhint'] = 'To switch staff: click a staff, or use the Tab key. The up and down arrow keys change the pitch of a selected note.';
$string['poly_report_all_ok'] = 'This staff is completely correct.';
$string['poly_report_all_bad'] = 'This staff is not completely correct.';
$string['solfege_imp_poly_title'] = 'Import from MuseScore, MusicXML or MIDI';
$string['solfege_draw_on'] = 'Drawing notes with the mouse: on (Alt or Caps Lock). Click the staff at the pitch of the note, also on a grey rest or a note of your own.';
$string['solfege_draw_off'] = 'Drawing notes with the mouse: off. Hold Alt, turn on Caps Lock, or click here.';
$string['solfege_rewind'] = 'To the start';
$string['solfege_seek_hint'] = 'Click or drag to jump to another position. Double-click a note in the staff to play from there.';
$string['solfege_draw_on_short'] = 'Drawing with the mouse: on (Alt or Caps Lock(click again to turn off))';
$string['solfege_draw_off_short'] = 'Drawing with the mouse: off (Alt, Caps Lock or click here)';
$string['solfege_meterchanges'] = 'Meter changes';
$string['solfege_meterchanges_help'] = 'Let the time signature change along the way, e.g. from 4/4 to 3/4 from bar 5, or alternate 7/8 and 8/8 every bar. You give from which bar (the number the student sees above the bar) which time signature applies. Choose "Decide myself" for single changes or "Repeating pattern" for a series of time signatures that keeps repeating. The time signature of bar 1 is the one above. An eighth note keeps its length; only the beats (and grouping) change. The count-in uses the first time signature. A pickup has the time signature of the first bar; when both "Add pickup" and "Includes the end of the piece" are on, the last bar must have the same time signature as the first. Cannot yet be combined with gaps.';
$string['solfege_showmeter'] = 'Add meter changes';
$string['solfege_tempo_label'] = 'Tempo';
$string['solfege_tempo_group'] = 'Tempo';
$string['solfege_tempo_group_help'] = 'Playback speed (notes per minute). Choose next to the number which note the tempo counts; with another unit the speed stays the same and the form converts the number. The first choice is the usual unit of the time signature. Converted to quarter notes the tempo must be between 30 and 240.';
$string['solfege_tempounit_q'] = 'quarter note';
$string['solfege_tempounit_e'] = 'eighth note';
$string['solfege_tempounit_dq'] = 'dotted quarter note';
$string['solfege_tempounit_h'] = 'half note';
$string['solfege_meter_from'] = 'from bar';
$string['solfege_meter_mode'] = 'How do you want to give the changes?';
$string['solfege_meter_mode_free'] = 'Decide myself';
$string['solfege_meter_mode_repeat'] = 'Repeating pattern';
$string['solfege_meter_add'] = '+ Add change';
$string['solfege_meter_delete'] = 'Remove';
$string['solfege_meter_up'] = 'Up';
$string['solfege_meter_down'] = 'Down';
$string['solfege_meter_text'] = 'Stored as';
$string['solfege_meter_pattern_add'] = '+ Time signature in pattern';
$string['solfege_meter_pattern_remove'] = 'Remove from pattern';
$string['solfege_meter_bad_order'] = 'Bar numbers must increase and may not repeat.';
$string['solfege_meter_bad_range'] = 'This bar number is outside the piece.';
$string['solfege_meter_first_label'] = 'bar 1: time signature above';
$string['solfege_meter_pattern_hint'] = 'The pattern repeats from this bar.';
$string['validation_meter_format'] = 'The meter changes are not filled in correctly.';
$string['validation_meter_rows'] = 'The bar numbers of the changes must increase, may not repeat and must lie within the piece (after the first bar).';
$string['validation_meter_first'] = 'A change from the first bar must have the same time signature as the one above.';
$string['validation_meter_nogaps'] = 'Meter changes cannot yet be combined with gaps.';
$string['validation_meter_end'] = 'With a pickup that also contains the end of the piece, the last bar must have the same time signature as the first.';
$string['validation_firstbar_full'] = 'For a complete piece (pickup and end of the piece) numbering starts at 1.';
$string['poly_voice_add'] = 'Add voice';
$string['poly_voice_remove'] = 'Remove this voice';
$string['poly_voice_n'] = 'Voice %a';
$string['poly_clef_treble'] = 'Treble clef (G clef)';
$string['poly_clef_bass'] = 'Bass clef (F clef)';
$string['poly_clef_c1'] = 'C clef (soprano)';
$string['poly_clef_c2'] = 'C clef (mezzo-soprano)';
$string['poly_clef_c3'] = 'C clef (alto)';
$string['poly_clef_c4'] = 'C clef (tenor)';

// Key changes (modulation)
$string['solfege_showkeys'] = 'Add key changes (modulation)';
$string['solfege_key_major'] = 'Major';
$string['solfege_key_minor'] = 'Minor';
$string['solfege_key_from'] = 'from bar';
$string['solfege_key_none'] = 'No key';
$string['solfege_key_add'] = '+ Add key change';
$string['solfege_key_delete'] = 'Delete';
$string['solfege_key_up'] = 'Up';
$string['solfege_key_down'] = 'Down';
$string['solfege_key_hint'] = 'A key change always starts at a bar line. Bar 1 has the key above.';
$string['solfege_key_warn_none'] = 'With "No key" all accidentals are written at the note. The "moveable do" note names are not available for this piece.';
$string['solfege_key_bad_order'] = 'Bar numbers must increase and may not repeat.';
$string['solfege_key_bad_range'] = 'This bar number is outside the piece (after the first bar).';
$string['validation_keys_format'] = 'The key changes are not filled in correctly.';
$string['validation_keys_rows'] = 'The bar numbers of the key changes must increase, may not repeat and must lie within the piece (after the first bar).';
$string['validation_keys_movable'] = 'With "No key" the "moveable do" note names cannot be used; choose fixed do or letters.';
$string['solfege_showtempo'] = 'Add tempo changes';
$string['solfege_expert'] = 'Expert settings';
$string['solfege_expert_inuse'] = 'Still in use, reset to the default first: {$a}';
$string['solfege_studenttempo'] = 'The student may adjust the tempo of the exercise';
$string['solfege_studenttempo_help'] = 'The student gets a slider and an input field for the tempo (40 bpm below and above the tempo of the question, within 30-240). The slider applies to playing the exercise and the student\'s own answer; with tempo changes all tempi change in the same proportion. The tempo is only shown above the notation if "Show tempo above the notation" is ticked.';
$string['solfege_stempo'] = 'Tempo';
$string['solfege_stempo_reset'] = 'Back to the tempo of the exercise';
$string['solfege_stempo_pct'] = '{$a} of the tempo of the exercise';
$string['solfege_showtempomarks'] = 'Show the tempo above the notation';
$string['solfege_tempo_from'] = 'from bar';
$string['solfege_tempo_add'] = '+ Add tempo change';
$string['solfege_tempo_delete'] = 'Delete';
$string['solfege_tempo_up'] = 'Up';
$string['solfege_tempo_down'] = 'Down';
$string['solfege_tempo_hint'] = 'A tempo change always starts at a bar line. Bar 1 has the tempo above; the unit is that of the main tempo.';
$string['solfege_tempo_bad_order'] = 'Bar numbers must increase and may not repeat.';
$string['solfege_tempo_bad_range'] = 'This bar number is outside the piece (after the first bar).';
$string['solfege_tempo_bad_value'] = 'This tempo is too slow or too fast.';
$string['validation_tempos_format'] = 'The tempo changes are not filled in correctly.';
$string['validation_tempos_rows'] = 'The bar numbers of the tempo changes must increase, may not repeat and must lie within the piece (after the first bar).';
$string['validation_tempos_range'] = 'A tempo in the changes is too slow or too fast (between 30 and 240 quarter notes per minute).';
