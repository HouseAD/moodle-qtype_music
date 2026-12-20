# Music question type (qtype_music)

A Moodle question type for music education. One question type, many exercises, with a graphical notation editor in the browser.

Status: first release, **beta**. Tested on Moodle 5.1.

## What it offers

**Music theory exercises** (from the original *Music Theory* question type by Eric Brisson): note writing and identification, keyboard input, key signatures, intervals, scales, chord quality and harmonic function. Most exercises can be randomised, and grading is automatic, without entering answers when creating the question.

**Solfège exercises** (added in this plugin): rhythm, melody and polyphonic (multi-voice) questions, in two forms: the teacher enters the exercise and the student writes or fills in the answer, or the other way round. Options include tempo (with a tempo control for the student), time signature and key changes, pickup bars, swing, gap exercises, ABC notation and importing a music file, and grading per beat, per bar or all-or-nothing.

**Playback and check**: the student plays or taps a rhythm or melody along with the notation, using the microphone or a MIDI keyboard, and the plugin compares the timing and pitch with the exercise.

Teachers can show or hide the more advanced settings with the *Expert settings* checkbox in the question form; the choice is remembered per teacher.

## Requirements

- Moodle 5.1 (other versions are not tested yet).
- A browser with JavaScript. Playback and check needs microphone access (or Web MIDI for a MIDI keyboard).

## Installation

1. Put the folder `music` in `question/type/` (in Moodle 5.1: `public/question/type/music`).
2. Log in as administrator and open *Site administration > Notifications*.

Or install the ZIP via *Site administration > Plugins > Install plugins*.

## Upgrading from `qtype_musictheory`

If your site has the earlier plugin `qtype_musictheory` (including versions with the solfège extension), install `qtype_music` next to it. The installation copies your questions, files, settings and tables to the new plugin. Afterwards, uninstall `qtype_musictheory` through *Site administration > Plugins > Plugins overview* **while its folder is still present**, then delete the folder. Take a full backup first. See the upgrade guide in the documentation.

## Privacy

- Playback and check can record the student's audio. Recordings are only made after the student gives consent, are stored in Moodle's file storage and are removed after a retention period that the administrator sets (*Site administration > Plugins > Question types > Music*).
- The plugin keeps counters of how often a student played an exercise and anonymous timing statistics. All personal data is covered by the Moodle Privacy API (export and deletion).
- By default the notation player loads its sounds from an external website (paulrosen.github.io, the abcjs soundfonts). The administrator can instead place soundfont files in `solfege/soundfonts/` (see the file `LEESMIJ.txt` there); the plugin then does not use the internet for sounds.

## License and credits

GNU GPL v3 or later (see `COPYING.txt`).

- Copyright 2013 Eric Brisson (original *Music Theory* question type, `qtype_musictheory`); with contributions by Jay Huber.
- Copyright 2026 Roy Huiskes (solfège exercises, Playback and check, tempo control, expert settings, migration from `qtype_musictheory`).

Third-party components (see `thirdpartylibs.xml`):

- Music Theory GUI and Keyboard Input (YUI modules) and the PHP library `lib/MusicTheory`, by Eric Brisson, MIT license.
- [abcjs](https://github.com/paulrosen/abcjs) 6.7.3 by Paul Rosen and Gregory Dyke, MIT license (`solfege/js/abcjs_basic.LICENSE`).
- Gonville notation glyphs used by the Music Theory GUI; see `yui/src/musictheoryui/js/MusThGUI/images_src/Gonville_Font_License.txt`.
