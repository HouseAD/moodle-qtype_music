/* Copyright (c) 2014 Eric Brisson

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
KeyboardInput.Control.Controller = function(canID, stateXML, callBackFunc) {

  this.canID = canID;
  this.canNode = Y.one('#' + canID);
  this.html5Can = this.canNode.getDOMNode();
  this.ctx = this.html5Can.getContext('2d');
  this.stateXML = Y.XML.parse(stateXML);
  this.state = new KeyboardInput.GUIState.State();
  this.state.setState(this.stateXML);
  this.coordMgr = new KeyboardInput.Render.CoordManager(this.state);
  this.html5Can.width = this.coordMgr.CANVAS_WIDTH;
  this.html5Can.height = this.coordMgr.CANVAS_HEIGHT;
  this.callBack = callBackFunc;
  this.bindEventListeners();
  this.ghostKey = null;
  this.renderer = new KeyboardInput.Render.Renderer(this.html5Can, this.state,
      this.coordMgr);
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
KeyboardInput.Control.Controller.prototype.getLocalCoord = function(e) {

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
KeyboardInput.Control.Controller.prototype.bindEventListeners = function() {

  if (!(this.state.editable)) {
    return;
  }

  var parent = this;

  KeyboardInput.Control.registerBackspace(this);
  KeyboardInput.Control.registerMidi(this);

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
    parent.removeGhostKey();
    parent.drawState();
  });

};

/**
 * Backspace deselects the most recently selected piano key of the question the
 * student last worked with. The listener is bound once for the whole page; it
 * ignores text fields and lists.
 *
 * @method registerBackspace
 * @param {KeyboardInput.Control.Controller} ctrl The (editable) controller.
 * @return {undefined}
 */
/**
 * Connects the question to the shared MIDI keyboard module (solfege/js/midi_input.js), which is loaded on demand.
 * A played key is selected on the piano; playing a selected key again deselects it (like a mouse click).
 *
 * @method registerMidi
 * @param {KeyboardInput.Control.Controller} ctrl The (editable) controller.
 * @return {undefined}
 */
KeyboardInput.Control.registerMidi = function(ctrl) {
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
        ctrl.toggleMidiKey(midi);
      }
    });
  });

};

KeyboardInput.Control.registerBackspace = function(ctrl) {

  var bs = KeyboardInput.Control.backspace = KeyboardInput.Control.backspace ||
      {list: [], active: null, bound: false};
  if (bs.list.indexOf(ctrl) < 0) {
    bs.list.push(ctrl);
    ctrl.html5Can.addEventListener('mousedown', function() {
      bs.active = ctrl;
      window.mtBackspaceOwner = 'piano';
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
      if (window.mtBackspaceOwner === 'solfege' || window.mtBackspaceOwner === 'canvas') {
        return;
      }
      bs.list = bs.list.filter(function(c) {
        return document.body.contains(c.html5Can);
      });
      var ctrl2 = (bs.active && bs.list.indexOf(bs.active) >= 0) ? bs.active :
          (bs.list.length === 1 ? bs.list[0] : null);
      if (ctrl2 && ctrl2.removeLastKey()) {
        ev.preventDefault();
      }
    });
    // Pijltjes: de laatst gekozen toets een halve toon omhoog of omlaag (Ctrl, Alt, PageUp of PageDown: een octaaf).
    document.addEventListener('keydown', function(ev) {
      var k = ev.key;
      var dir = 0;
      var octave = false;
      if (ev.metaKey || ev.shiftKey || ev.defaultPrevented) {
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
        octave = true;
      }
      else if (k === 'PageDown') {
        dir = -1;
        octave = true;
      }
      else {
        return;
      }
      if (ev.ctrlKey || ev.altKey) {
        octave = true;
      }
      if (window.mtBackspaceOwner !== 'piano') {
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
      if (ctrl3 && ctrl3.moveActiveKey(dir, octave)) {
        ev.preventDefault();
      }
    });
  }

};

/**
 * Selects or deselects the piano key that matches a MIDI note number.
 *
 * @method toggleMidiKey
 * @param {Number} midi The MIDI note number (60 = C4).
 * @return {Boolean} True if the state changed.
 */
KeyboardInput.Control.Controller.prototype.toggleMidiKey = function(midi) {

  var kb = this.state.keyboard;
  var register = Math.floor(midi / 12) - 1;
  var key = (kb.keys[register]) ? kb.keys[register][((midi % 12) + 12) % 12] : null;
  if (!key || !key.editable) {
    return false;
  }
  if (key.selected) {
    key.selected = false;
    this.selOrder = (this.selOrder || []).filter(function(k) {
      return k !== key;
    });
  }
  else {
    if (kb.maxKeys <= 0) {
      return false;
    }
    var order = (this.selOrder || []).filter(function(k) {
      return k.selected;
    });
    kb.getKeys('selected').forEach(function(k) {
      if (order.indexOf(k) < 0) {
        order.unshift(k);
      }
    });
    while (order.length >= kb.maxKeys) {
      order.shift().selected = false;
    }
    key.selected = true;
    order.push(key);
    this.selOrder = order;
  }
  this.removeGhostKey();
  this.drawState();
  this.callBack(this.state.getState());
  return true;

};

/**
 * Moves the most recently selected key (the one marked with an orange edge when
 * several keys are selected) up or down: one key (semitone) at a time, skipping
 * keys that are selected or not editable, or one octave.
 *
 * @method moveActiveKey
 * @param {Number} dir 1 for up, -1 for down.
 * @param {Boolean} octave True to move an octave.
 * @return {Boolean} True if the arrow key belonged to a selected key.
 */
KeyboardInput.Control.Controller.prototype.moveActiveKey = function(dir, octave) {

  var kb = this.state.keyboard;
  var order = (this.selOrder || []).filter(function(k) {
    return k.selected && k.editable;
  });
  if (order.length === 0) {
    order = kb.getKeys('selected').filter(function(k) {
      return k.editable;
    });
  }
  if (order.length === 0) {
    return false;
  }
  var key = order[order.length - 1];
  var midi = (key.register + 1) * 12 + key.pitchClass;
  var target = null;
  var m = midi;
  var i;
  for (i = 0; i < 128 && target === null; i++) {
    m += octave ? dir * 12 : dir;
    var reg = Math.floor(m / 12) - 1;
    if (!kb.keys[reg]) {
      if (octave || m < 0 || m > 140) {
        break;
      }
      continue;
    }
    var cand = kb.keys[reg][((m % 12) + 12) % 12];
    if (cand && cand.editable && !cand.selected) {
      target = cand;
    }
    if (octave) {
      break;
    }
  }
  if (target === null) {
    return true;
  }
  key.selected = false;
  target.selected = true;
  order[order.length - 1] = target;
  this.selOrder = order;
  this.removeGhostKey();
  this.drawState();
  this.callBack(this.state.getState());
  return true;

};

/**
 * Deselects the most recently selected editable key (or, for a restored
 * answer, the last selected editable key).
 *
 * @method removeLastKey
 * @return {Boolean} True if a key was deselected.
 */
KeyboardInput.Control.Controller.prototype.removeLastKey = function() {

  var kb = this.state.keyboard;
  var order = (this.selOrder || []).filter(function(k) {
    return k.selected && k.editable;
  });
  if (order.length === 0) {
    order = kb.getKeys('selected').filter(function(k) {
      return k.editable;
    });
  }
  if (order.length === 0) {
    return false;
  }
  var key = order.pop();
  key.selected = false;
  this.selOrder = order;
  this.removeGhostKey();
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
KeyboardInput.Control.Controller.prototype.onMouseClick = function(point) {

  var elem = this.coordMgr.getElementFromPoint(point);
  if (elem !== null) {
    var key = this.state.keyboard.getKey(elem.register, elem.pitchClass);
    if (key.editable) {
      var kb = this.state.keyboard;
      if (!key.selected) {
        if (kb.maxKeys > 0) {
          // Keep track of the order of selection; when the maximum is
          // reached, the newly pressed key replaces the oldest selected key.
          var order = (this.selOrder || []).filter(function(k) {
            return k.selected;
          });
          kb.getKeys('selected').forEach(function(k) {
            if (order.indexOf(k) < 0) {
              order.unshift(k);
            }
          });
          while (order.length >= kb.maxKeys) {
            order.shift().selected = false;
          }
          key.selected = true;
          order.push(key);
          this.selOrder = order;
          this.drawState();
          this.callBack(this.state.getState());
        }
      }
      else {
        key.selected = false;
        this.drawState();
        this.callBack(this.state.getState());
      }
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
KeyboardInput.Control.Controller.prototype.onMouseMove = function(point) {

  var elem = this.coordMgr.getElementFromPoint(point);
  if (elem !== null) {
    var key = this.state.keyboard.getKey(elem.register, elem.pitchClass);
    if (!key.selected) {
      if (this.ghostKey !== null) {
        this.ghostKey.isGhost = false;

      }
      key.isGhost = true;
      this.ghostKey = key;
      this.drawState();
    }
  }
  else {
    this.removeGhostKey();
    this.drawState();
  }
};

/**
 * Deletes the current ghost key (if displayed) from the canvas state.
 *
 * @method removeGhostKey
 * @return {undefined}
 */
KeyboardInput.Control.Controller.prototype.removeGhostKey = function() {

  if (this.ghostKey !== null && typeof(this.ghostKey !== 'undefined')) {
    this.ghostKey.isGhost = false;
    this.ghostKey = null;
  }
};

/**
 * Draws the canvas state.
 *
 * @method drawState
 * @return {undefined}
 */
KeyboardInput.Control.Controller.prototype.drawState = function() {

  // With more than one key selected, mark the key the arrow keys will move.
  var selKeys = this.state.keyboard.getKeys('selected');
  var lastKey = null;
  if (selKeys.length > 1) {
    var ord = (this.selOrder || []).filter(function(k) {
      return k.selected && k.editable;
    });
    lastKey = ord.length ? ord[ord.length - 1] : null;
  }
  Y.Array.each(this.state.keyboard.getKeys('all'), function(k) {
    k.isLast = (k === lastKey);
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