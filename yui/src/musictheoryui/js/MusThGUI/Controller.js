/* Copyright (c) 2013 Eric Brisson

 Permission is hereby granted, free of charge, to any person obtaining a copy
 of this software and associated documentation files (the "Software"), to deal
 in the Software without restriction, including without limitation the rights
 to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 copies of the Software, and to permit persons to whom the Software is
 furnished to do so, subject to the following conditions:

 The above copyright notice and this permission notice shall be included in
 all copies or substantial portions of the Software.

 THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 THE SOFTWARE. */

/**
 * The Controller object instantiates the canvas and handles mouse
 * events.
 *
 * @class Controller
 * @namespace Control
 *
 * @constructor
 * @param {String} canID The id of the HTMl 5 canvas to which this application
 * will be bound.
 * @param {String} stateXML The canvas state as xml.
 * @param {Function} callBackFunc A function that the controller will use
 * to send the current canvas state back the caller, whenever the state changes.
 * This function should accept one argument which provides the current state of
 * the canvas, as an xml string.
 * @return {undefined}
 */
MusThGUI.Control.Controller = function(canID, stateXML, callBackFunc) {

	this.canID = canID;
	this.canNode = Y.one('#' + canID);
	this.html5Can = this.canNode.getDOMNode();
	this.ctx = this.html5Can.getContext('2d');
	this.stateXML = Y.XML.parse(stateXML);
	this.state = new MusThGUI.GUIState.State();
	this.state.setState(this.stateXML);
	this.coordMgr = new MusThGUI.Render.CoordManager(this.state);
	this.html5Can.width = this.coordMgr.canvasWidth;
	this.html5Can.height = this.coordMgr.canvasHeight;
	this.callBack = callBackFunc;
	this.inputDialog = null;
	this.bindEventListeners();
	this.ghostNote = null;
	this.ghostAcc = null;
	this.history = [];

	var parent = this;
	this.glyphProvider = new MusThGUI.Render.GlyphProvider(function() {
		parent.onImagesLoaded();
	});

};

/**
 * Callback function indicating that canvas images have been loaded. Finishes
 * canvases initialization.
 *
 * @method onImagesLoaded
 * @return {undefined}
 */
MusThGUI.Control.Controller.prototype.onImagesLoaded = function() {

	this.renderer = new MusThGUI.Render.Renderer(this.html5Can, this.state,
			this.coordMgr, this.glyphProvider);
	this.drawState();

};

/**
 * Translates the window-based point location of a mouse event into a
 * canvas-based location.
 *
 * @method getLocalCoord
 * @param {Event} e The mouse event.
 * @return {Object} An object literal with properties x and y, representing
 * the canvas based location.
 */
MusThGUI.Control.Controller.prototype.getLocalCoord = function(e) {

	var canOrigin = {x: this.canNode.getXY()[0],
		y: this.canNode.getXY()[1]};
	return {x: e.pageX - canOrigin.x, y: e.pageY - canOrigin.y};

};

/**
 * Binds listener functions to mouse events.
 *
 * @method bindEventListeners
 * @return {undefined}
 */
MusThGUI.Control.Controller.prototype.bindEventListeners = function() {

	if (!(this.state.editable)) {
		return;
	}

	var parent = this;

	MusThGUI.Control.registerBackspace(this);
	MusThGUI.Control.registerMidi(this);

	this.canNode.detachAll();

	this.canNode.on('click', function(e) {
		var coord = parent.getLocalCoord(e);
		parent.onMouseClick({x: coord.x, y: coord.y});
	});

	this.canNode.on('mousemove', function(e) {
		var coord = parent.getLocalCoord(e);
		parent.onMouseMove({x: coord.x, y: coord.y});
	});

	this.canNode.on('mouseleave', function() {
		parent.removeGhostNote();
		parent.removeGhostAcc();
		parent.clearToolbarOverlays();
		parent.drawState();
	});

};

/**
 * Backspace removes the most recently placed answer note or key signature
 * accidental of the question the student last worked with. The listener is
 * bound once for the whole page; it ignores text fields and lists.
 *
 * @method registerBackspace
 * @param {MusThGUI.Control.Controller} ctrl The (editable) controller.
 * @return {undefined}
 */
/**
 * Connects the question to the shared MIDI keyboard module (solfege/js/midi_input.js), which is loaded on demand.
 *
 * @method registerMidi
 * @param {MusThGUI.Control.Controller} ctrl The (editable) controller.
 * @return {undefined}
 */
MusThGUI.Control.registerMidi = function(ctrl) {
	function midiReady(fn) {
		if (window.mtMidi) { fn(); return; }
		(window.mtMidiQueue = window.mtMidiQueue || []).push(fn);
		if (!window.mtMidiLoading) {
			window.mtMidiLoading = true;
			var sc = document.createElement('script');
			sc.async = true;
			sc.src = ((window.M && window.M.cfg && window.M.cfg.wwwroot) || '') + '/question/type/music/solfege/js/midi_input.js';
			document.head.appendChild(sc);
		}
	}
	midiReady(function() {
		window.mtMidi.register({
			el: ctrl.html5Can.parentNode || ctrl.html5Can,
			alive: function() {
				return document.body.contains(ctrl.html5Can);
			},
			onNote: function(midi) {
				ctrl.placeMidiNote(midi);
			}
		});
	});

};

MusThGUI.Control.registerBackspace = function(ctrl) {

	var bs = MusThGUI.Control.backspace = MusThGUI.Control.backspace ||
			{list: [], active: null, bound: false};
	if (bs.list.indexOf(ctrl) < 0) {
		bs.list.push(ctrl);
		ctrl.html5Can.addEventListener('mousedown', function() {
			bs.active = ctrl;
			window.mtBackspaceOwner = 'canvas';
		});
	}
	if (!bs.bound) {
		bs.bound = true;
		document.addEventListener('keydown', function(ev) {
			if (ev.key !== 'Backspace' || ev.ctrlKey || ev.altKey || ev.metaKey || ev.defaultPrevented) {
				return;
			}
			var t = ev.target;
			var tag = (t && t.tagName) ? t.tagName.toLowerCase() : '';
			if (tag === 'input' || tag === 'textarea' || tag === 'select' || (t && t.isContentEditable)) {
				return;
			}
			if (window.mtBackspaceOwner === 'solfege' || window.mtBackspaceOwner === 'piano') {
				return;
			}
			bs.list = bs.list.filter(function(c) {
				return document.body.contains(c.html5Can);
			});
			var ctrl2 = (bs.active && bs.list.indexOf(bs.active) >= 0) ? bs.active :
					(bs.list.length === 1 ? bs.list[0] : null);
			if (ctrl2 && ctrl2.removeLastEntry()) {
				ev.preventDefault();
			}
		});
		// Arrow keys: move the active note (the one placed last) up or down one line or space.
		// Shift = accidental, Ctrl, Alt, PageUp or PageDown = one octave.
		document.addEventListener('keydown', function(ev) {
			var k = ev.key;
			var dir = 0;
			var mode = 'step';
			if (ev.metaKey || ev.defaultPrevented) {
				return;
			}
			if (k === 'ArrowUp') {
				dir = 1;
			}
			else if (k === 'ArrowDown') {
				dir = -1;
			}
			else if (k === 'PageUp') {
				dir = 1;
				mode = 'oct';
			}
			else if (k === 'PageDown') {
				dir = -1;
				mode = 'oct';
			}
			else {
				return;
			}
			if (ev.ctrlKey || ev.altKey) {
				mode = 'oct';
			}
			else if (ev.shiftKey && mode === 'step') {
				mode = 'acc';
			}
			if (window.mtBackspaceOwner !== 'canvas') {
				return;
			}
			var t = ev.target;
			var tag = (t && t.tagName) ? t.tagName.toLowerCase() : '';
			if (tag === 'input' || tag === 'textarea' || tag === 'select' || (t && t.isContentEditable)) {
				return;
			}
			bs.list = bs.list.filter(function(c) {
				return document.body.contains(c.html5Can);
			});
			var ctrl3 = (bs.active && bs.list.indexOf(bs.active) >= 0) ? bs.active :
					(bs.list.length === 1 ? bs.list[0] : null);
			if (ctrl3 && ctrl3.moveActiveNote(dir, mode)) {
				ev.preventDefault();
			}
		});
	}

};

/**
 * Places a note played on a MIDI keyboard: in the first answer column with room, spelled with sharps (or flats when
 * the flat is selected in the toolbar or the key signature has flats). A single answer note is replaced.
 *
 * @method placeMidiNote
 * @param {Number} midi The MIDI note number (60 = C4).
 * @return {Boolean} True if a note was placed.
 */
MusThGUI.Control.Controller.prototype.placeMidiNote = function(midi) {

	var staves = this.state.staffSystem.staves;
	var flats = false;
	var hasAccToolbar = this.state.hasToolbar('acc');
	var s, c, i;
	if (hasAccToolbar && this.state.getToolbar('acc').selectedSymbol() === 'b') {
		flats = true;
	}
	for (s = 0; s < staves.length && !flats; s++) {
		if (staves[s].keySign) {
			for (i = 0; i < staves[s].keySign.accidentals.length; i++) {
				if (staves[s].keySign.accidentals[i].type === 'b') {
					flats = true;
				}
			}
		}
	}
	var sp = window.mtMidi.spell(midi, flats);
	if (sp.black && !hasAccToolbar) {
		return false;
	}
	var name = sp.letter + sp.register;
	var coord = this.coordMgr;
	var noteVal = (this.state.hasToolbar('noteVal')) ?
			this.state.getToolbar('noteVal').selectedSymbol() : 'whole';

	function visible(clef) {
		var top = coord.notes[coord.topNotes[clef]];
		var idx = coord.notes[name];
		return typeof(idx) !== 'undefined' && idx <= top &&
				idx >= top - (4 * coord.max_num_ledger_lines + 10);
	}

	this.removeGhostNote();
	this.removeGhostAcc();

	var make = function() {
		return new MusThGUI.GUIState.Note(sp.letter, sp.register, sp.acc, noteVal, true, false);
	};
	var placed = null;
	var col = null;
	for (s = 0; s < staves.length && placed === null; s++) {
		if (!visible(staves[s].clef)) {
			continue;
		}
		for (c = 0; c < staves[s].noteColumns.length; c++) {
			col = staves[s].noteColumns[c];
			var cand = make();
			if (col.noteAddible(cand)) {
				col.addNote(cand);
				placed = cand;
				break;
			}
		}
	}
	if (placed === null) {
		// One answer slot that is already filled: replace that note.
		var slots = 0;
		var mine = [];
		Y.Array.each(staves, function(staff) {
			Y.Array.each(staff.noteColumns, function(cl) {
				var fixed = 0;
				Y.Array.each(cl.notes, function(n) {
					if (!n.isGhost) {
						if (n.editable) {
							mine.push({col: cl, note: n});
						}
						else {
							fixed++;
						}
					}
				});
				slots += Math.max(0, cl.maxNotes - fixed);
			});
		});
		if (slots === 1 && mine.length === 1 && visible(staves[0].clef)) {
			if (typeof(mine[0].col.rearrangeStems) === 'function') {
				mine[0].col.removeNote(mine[0].note);
			}
			else {
				mine[0].col.notes.splice(mine[0].col.notes.indexOf(mine[0].note), 1);
			}
			placed = make();
			mine[0].col.addNote(placed);
		}
	}
	if (placed === null) {
		return false;
	}
	this.history.push(placed);
	this.drawState();
	this.callBack(this.state.getState());
	return true;

};

/**
 * Finds the active note: the editable note placed last (or, for a restored
 * answer, the last editable note).
 *
 * @method findActiveNote
 * @return {Object} {col, note, staffID, count} or null; count is the number of editable notes.
 */
MusThGUI.Control.Controller.prototype.findActiveNote = function() {

	var staves = this.state.staffSystem.staves;
	var count = 0;
	var last = null;
	var s, c, i;
	var notes;

	function locate(obj) {
		var si, ci;
		for (si = 0; si < staves.length; si++) {
			for (ci = 0; ci < staves[si].noteColumns.length; ci++) {
				if (staves[si].noteColumns[ci].notes.indexOf(obj) >= 0) {
					return {col: staves[si].noteColumns[ci], note: obj, staffID: si};
				}
			}
		}
		return null;
	}

	for (s = 0; s < staves.length; s++) {
		for (c = 0; c < staves[s].noteColumns.length; c++) {
			notes = staves[s].noteColumns[c].notes;
			for (i = 0; i < notes.length; i++) {
				if (notes[i].editable && !notes[i].isGhost) {
					count++;
					last = {col: staves[s].noteColumns[c], note: notes[i], staffID: s};
				}
			}
		}
	}
	if (last === null) {
		return null;
	}
	for (i = this.history.length - 1; i >= 0; i--) {
		if (this.history[i] instanceof MusThGUI.GUIState.Note && this.history[i].editable &&
				!this.history[i].isGhost) {
			var found = locate(this.history[i]);
			if (found !== null) {
				last = found;
				break;
			}
		}
	}
	last.count = count;
	return last;

};

/**
 * Moves the active note: one line or space up or down ('step'), one octave
 * ('oct'), or its accidental one step ('acc', only with an accidental toolbar).
 * Notes outside the visible staff, or in a column that can't take them, stay put.
 *
 * @method moveActiveNote
 * @param {Number} dir 1 for up, -1 for down.
 * @param {String} mode 'step', 'oct' or 'acc'.
 * @return {Boolean} True if the arrow key belonged to an active note.
 */
MusThGUI.Control.Controller.prototype.moveActiveNote = function(dir, mode) {

	var f = this.findActiveNote();
	if (f === null) {
		return false;
	}
	var note = f.note;
	var col = f.col;
	var coord = this.coordMgr;
	var i;

	this.removeGhostNote();
	this.removeGhostAcc();

	if (mode === 'acc') {
		if (!this.state.hasToolbar('acc')) {
			return true;
		}
		var order = ['bb', 'b', 'n', '#', 'x'];
		var avail = [];
		var btns = this.state.getToolbar('acc').buttons;
		for (i = 0; i < order.length; i++) {
			var j;
			for (j = 0; j < btns.length; j++) {
				if (btns[j].symbol === order[i]) {
					avail.push(order[i]);
					break;
				}
			}
		}
		var at = avail.indexOf(note.accidental);
		var to = at + dir;
		if (at < 0 || to < 0 || to >= avail.length) {
			return true;
		}
		note.accidental = avail[to];
		this.drawState();
		this.callBack(this.state.getState());
		return true;
	}

	var id = coord.notes[note.letter + note.register];
	if (typeof(id) === 'undefined') {
		return true;
	}
	var clef = this.state.staffSystem.staves[f.staffID].clef;
	var top = coord.notes[coord.topNotes[clef]];
	var low = top - (4 * coord.max_num_ledger_lines + 10);
	var nid = id;
	var name;
	var moved = null;
	var tries = (mode === 'oct') ? 1 : 8;
	col.removeNote(note);
	for (i = 0; i < tries && moved === null; i++) {
		nid += dir * (mode === 'oct' ? 7 : 1);
		name = coord.notes[nid];
		if (typeof(name) === 'undefined' || nid > top || nid < low) {
			break;
		}
		var cand = new MusThGUI.GUIState.Note(name.charAt(0), parseInt(name.substr(1), 10),
				note.accidental, note.noteValue, true, false);
		// A step onto a note that is already in the column is skipped.
		if (col.inColumn(cand) === null && col.noteAddible(cand)) {
			moved = cand;
		}
	}
	if (moved !== null) {
		col.addNote(moved);
		for (i = 0; i < this.history.length; i++) {
			if (this.history[i] === note) {
				this.history[i] = moved;
			}
		}
		this.history.push(moved);
	}
	else {
		col.addNote(note);
	}
	this.drawState();
	this.callBack(this.state.getState());
	return true;

};

/**
 * Removes the most recently placed editable note or key signature accidental.
 * When nothing was placed in this session (for example a restored answer), the
 * last editable note, or else the last editable accidental, is removed.
 *
 * @method removeLastEntry
 * @return {Boolean} True if something was removed.
 */
MusThGUI.Control.Controller.prototype.removeLastEntry = function() {

	var staves = this.state.staffSystem.staves;
	var found = null;
	var s, c, i;

	function locate(obj) {
		var si, ci, ai;
		for (si = 0; si < staves.length; si++) {
			for (ci = 0; ci < staves[si].noteColumns.length; ci++) {
				if (staves[si].noteColumns[ci].notes.indexOf(obj) >= 0) {
					return {col: staves[si].noteColumns[ci], obj: obj};
				}
			}
			ai = staves[si].keySign ? staves[si].keySign.accidentals.indexOf(obj) : -1;
			if (ai >= 0) {
				return {keySign: staves[si].keySign, idx: ai, obj: obj};
			}
		}
		return null;
	}

	this.removeGhostNote();
	this.removeGhostAcc();

	while (found === null && this.history.length > 0) {
		var o = this.history.pop();
		if (o.editable && !o.isGhost) {
			found = locate(o);
		}
	}
	if (found === null) {
		for (s = staves.length - 1; s >= 0 && found === null; s--) {
			for (c = staves[s].noteColumns.length - 1; c >= 0 && found === null; c--) {
				var notes = staves[s].noteColumns[c].notes;
				for (i = notes.length - 1; i >= 0; i--) {
					if (notes[i].editable && !notes[i].isGhost) {
						found = {col: staves[s].noteColumns[c], obj: notes[i]};
						break;
					}
				}
			}
		}
		for (s = staves.length - 1; s >= 0 && found === null; s--) {
			var accs = staves[s].keySign ? staves[s].keySign.accidentals : [];
			for (i = accs.length - 1; i >= 0; i--) {
				if (accs[i].editable && !accs[i].isGhost) {
					found = {keySign: staves[s].keySign, idx: i, obj: accs[i]};
					break;
				}
			}
		}
	}
	if (found === null) {
		return false;
	}
	if (found.col) {
		if (typeof(found.col.rearrangeStems) === 'function') {
			found.col.removeNote(found.obj);
		}
		else {
			found.col.notes.splice(found.col.notes.indexOf(found.obj), 1);
		}
	}
	else {
		found.keySign.accidentals.splice(found.idx, 1);
	}
	this.drawState();
	this.callBack(this.state.getState());
	return true;

};

/**
 * Handles a canvas mouse click event.
 *
 * @method onMouseClick
 * @param {Object} point An object literal representing the location of the
 * mouse click, with properties x and y.
 * @return {undefined}
 */
MusThGUI.Control.Controller.prototype.onMouseClick = function(point) {

	var elem = this.getElementFromPoint(point);
	var letter, register;

	if (elem.elemType !== null) {
		// Note
		if (elem.elemType === 'note') {
			var staff = this.state.staffSystem.staves[elem.staffID];
			var noteCol = staff.noteColumns[elem.colID];
			letter = elem.noteName.substr(0, 1);
			register = parseInt(elem.noteName.substr(1, 1), 10);
			var acc = (this.state.hasToolbar('acc')) ?
					this.state.getToolbar('acc').selectedSymbol() :
					'n';
			var noteVal = (this.state.hasToolbar('noteVal')) ?
					this.state.getToolbar('noteVal').selectedSymbol() :
					'whole';
			var newNote = new MusThGUI.GUIState.Note(letter, register, acc,
					noteVal, true, false);
			if (noteCol.noteAddible(newNote)) {

				this.removeGhostNote();
				noteCol.addNote(newNote);
				this.history.push(newNote);
				this.callBack(this.state.getState());
			}
			else if (noteCol.noteRemovable(newNote)) {
				// A different accidental is selected: change the accidental of the
				// placed note instead of removing it (click again to remove).
				var placed = noteCol.inColumn(newNote);
				if (this.state.hasToolbar('acc') && placed !== null &&
						placed.accidental !== acc) {
					placed.accidental = acc;
				}
				else {
					noteCol.removeNote(newNote);
				}
				this.callBack(this.state.getState());
			}
		}
		// key signature
		else if (elem.elemType === 'keysign' && this.state.hasToolbar('acc')) {
			var keySign =
					this.state.staffSystem.staves[elem.staffID].keySign;
			var col = (elem.colID > (keySign.totalAccColumns - 1)) ?
					keySign.totalAccColumns : elem.colID;
			letter = elem.noteName.substr(0, 1);
			register = parseInt(elem.noteName.substr(1, 1), 10);
			if (keySign.containsEditableAccidental(letter, register, col)) {
				keySign.removeAccidental(col);
				this.callBack(this.state.getState());
			}
			else {
				if (!(keySign.isFull()) && !(keySign.columnIsFull(col))) {
					if (this.state.hasToolbar('acc')) {
						var tbrSel = this.state.getToolbar('acc').selectedSymbol();
						if (tbrSel === '#' || tbrSel === 'b') {
							var newAcc = new MusThGUI.GUIState.KeySignAcc(
									this.state.getToolbar('acc').selectedSymbol(),
									letter, register, true, false);
							this.removeGhostAcc();
							keySign.addAccidental(newAcc);
							this.history.push(newAcc);
							this.callBack(this.state.getState());
						}
					}
				}
			}
		}
		// Toolbar button
		else if (elem.elemType === 'toolbar') {
			this.state.getToolbar(elem.toolbarName).select(elem.buttonID);
			if (elem.toolbarName === 'acc') {
				this.applyAccToSingleNote();
			}
		}
		// Text input
		else if (elem.elemType === 'textInput') {
			var parent = this;
			Y.Array.each(this.state.staffSystem.staves, function(staff) {
				var textInput = staff.noteColumns[elem.colID].textInput;
				if (textInput !== null) {
					if (typeof(parent.inputDialog) === 'undefined') {
						parent.inputDialog = new MusThGUI.Control.InputDialog(
								parent, parent.parsedXML);
					}
					parent.inputDialog.colID = elem.colID;
					parent.inputDialog.show();
				}
			});
		}
		this.drawState();
	}

};

/**
 * When the question has room for exactly one answer note and that note has been
 * placed, choosing another accidental in the toolbar changes the accidental of
 * that note. (Questions with more answer notes are not affected.)
 *
 * @method applyAccToSingleNote
 * @return {undefined}
 */
MusThGUI.Control.Controller.prototype.applyAccToSingleNote = function() {

	var slots = 0;
	var notes = [];
	Y.Array.each(this.state.staffSystem.staves, function(staff) {
		Y.Array.each(staff.noteColumns, function(col) {
			var fixed = 0;
			Y.Array.each(col.notes, function(n) {
				if (!n.isGhost) {
					if (n.editable) {
						notes.push(n);
					}
					else {
						fixed++;
					}
				}
			});
			slots += Math.max(0, col.maxNotes - fixed);
		});
	});
	if (slots === 1 && notes.length === 1) {
		var sym = this.state.getToolbar('acc').selectedSymbol();
		if (typeof(sym) !== 'undefined' && notes[0].accidental !== sym) {
			notes[0].accidental = sym;
			this.callBack(this.state.getState());
		}
	}

};

/**
 * Handles a canvas mouse move event.
 *
 * @method onMouseMove
 * @param {Object} point An object literal representing the location of the
 * mouseover event, with properties x and y.
 * @return {undefined}
 */
MusThGUI.Control.Controller.prototype.onMouseMove = function(point) {

	this.removeGhostNote();
	this.removeGhostAcc();
	this.clearToolbarOverlays();
	var letter, register;

	var elem = this.getElementFromPoint(point);
	if (elem.elemType !== null) {
		if (elem.elemType === 'note') {
			var staff = this.state.staffSystem.staves[elem.staffID];
			var noteCol = staff.noteColumns[elem.colID];
			letter = elem.noteName.substr(0, 1);
			register = elem.noteName.substr(1, 1);
			var acc = (this.state.hasToolbar('acc')) ?
					this.state.getToolbar('acc').selectedSymbol() :
					'n';
			var noteVal = (this.state.hasToolbar('noteVal')) ?
					this.state.getToolbar('noteVal').selectedSymbol() :
					'whole';
			var newNote = new MusThGUI.GUIState.Note(letter, register, acc,
					noteVal, true, true);
			if (noteCol.noteAddible(newNote)) {
				noteCol.addNote(newNote);
				this.ghostNote = {note: newNote, staffID: elem.staffID,
					colID: elem.colID};
			}
		}
		else if (elem.elemType === 'keysign' && this.state.hasToolbar('acc')) {
			var keySign =
					this.state.staffSystem.staves[elem.staffID].keySign;
			var col = (elem.colID > (keySign.totalAccColumns - 1)) ?
					keySign.totalAccColumns : elem.colID;
			letter = elem.noteName.substr(0, 1);
			register = parseInt(elem.noteName.substr(1, 1), 10);

			if (!(keySign.isFull()) && !(keySign.columnIsFull(col))) {
				if (this.state.hasToolbar('acc')) {
					var tbrSel = this.state.getToolbar('acc').selectedSymbol();
					if (tbrSel === '#' || tbrSel === 'b') {
						var newAcc = new MusThGUI.GUIState.KeySignAcc(
								this.state.getToolbar('acc').selectedSymbol(),
								letter, register, true, true);
						keySign.addAccidental(newAcc);
						this.ghostAcc = {staffID: elem.staffID};
					}
				}
			}
		}
		else if (elem.elemType === 'toolbar') {
			if (elem.buttonID !==
					this.state.getToolbar(elem.toolbarName).selectedID()) {
				this.state.getToolbar(elem.toolbarName).
						setMouseOverlay(elem.buttonID);
			}
		}
	}
	else {
		this.clearToolbarOverlays();
	}
	this.drawState();
};

/**
 * Given a mouse event location, determine if a canvas element (note,
 * key signature accidental, toolbar button, text input) was involved, and if
 * so, return the element.
 *
 * @method getElementFromPoint
 * @param {Object} point An object literal representing the location of the
 * mouse event, with properties x and y.
 * @return {Object} An object literal with a property 'elemType' indicating the
 * type of element that was involved (if null, no element was involved).
 * Additional properties, customized for a given type, provide additional
 * details on the element.
 */
MusThGUI.Control.Controller.prototype.getElementFromPoint = function(point) {

	var staves = [];

	Y.Array.each(this.state.staffSystem.staves, function(staff) {

		staves.push(staff.clef);

	});

	var numCols = this.state.staffSystem.staves[0].noteColumns.length;
	var totalAccColumns =
			this.state.staffSystem.staves[0].keySign.totalAccColumns;
	var elem =
			this.coordMgr.getElementByPos(point, staves, numCols, totalAccColumns,
			this.state.toolbars, this.state.staffSystem.hasTextInput());

	return elem;

};

/**
 * Deletes the current ghost note (if displayed) from the canvas state.
 *
 * @method removeGhostNote
 * @return {undefined}
 */
MusThGUI.Control.Controller.prototype.removeGhostNote = function() {

	if (this.ghostNote !== null && typeof(this.ghostNote !== 'undefined')) {
		var gNoteSt = this.state.staffSystem.staves[this.ghostNote.staffID];
		gNoteSt.noteColumns[this.ghostNote.colID].removeGhostNote();
		this.ghostNote = null;
	}

};

/**
 * Deletes the current ghost accidental (if displayed) from the canvas state.
 *
 * @method removeGhostAcc
 * @return {undefined}
 */
MusThGUI.Control.Controller.prototype.removeGhostAcc = function() {

	if (this.ghostAcc !== null && typeof(this.ghostAcc) !== 'undefined') {
		var gAccSt = this.state.staffSystem.staves[this.ghostAcc.staffID];
		if (gAccSt.keySign.accidentals.length > 0) {
			var i = gAccSt.keySign.accidentals.length - 1;
			if (gAccSt.keySign.accidentals[i].isGhost) {
				gAccSt.keySign.removeAccidental(i);
			}
		}
	}

};

/**
 * Disables the overlay effect for all toolbar buttons for which it is enabled.
 *
 * @method clearToolbarOverlays
 * @return {undefined}
 */
MusThGUI.Control.Controller.prototype.clearToolbarOverlays = function() {

	if (this.state.toolbars.length > 0) {
		var i;
		for (i = 0; i < this.state.toolbars.length; i++) {
			this.state.toolbars[i].setMouseOverlay(null);
		}
	}

};

/**
 * Draws the canvas state.
 *
 * @method drawState
 * @return {undefined}
 */
MusThGUI.Control.Controller.prototype.drawState = function() {

	// With more than one answer note, mark the note the arrow keys will move.
	var act = this.findActiveNote();
	Y.Array.each(this.state.staffSystem.staves, function(staff) {
		Y.Array.each(staff.noteColumns, function(cl) {
			Y.Array.each(cl.notes, function(n) {
				n.isActive = (act !== null && act.count > 1 && n === act.note);
			});
		});
	});
	if (typeof(this.renderer) !== 'undefined') {
		if (this.renderer !== null) {
			this.ctx.fillStyle = 'white';
			this.ctx.fillRect(0, 0, this.coordMgr.canvasWidth,
					this.coordMgr.canvasHeight);
			this.renderer.draw();
		}
	}

};

/**
 * Given a column ID and a text input value, sets the value of the column's text
 * input to the given value.
 *
 * @method setColTextInput
 * @param {Number} colID The zero-based ID of the column.
 * @param {String} value The value to be assigned to the text input.
 * @return {undefined}
 */
MusThGUI.Control.Controller.prototype.setColTextInput = function(colID,
		value) {

	var parent = this;

	Y.Array.each(this.state.staffSystem.staves, function(staff) {

		var textInput = staff.noteColumns[colID].textInput;
		if (textInput !== null) {
			textInput.value = value;
			parent.callBack(parent.state.getState());
			parent.drawState();
		}

	});

};