/**
 * @file
 * Intro animation (front page, once per browser session).
 *
 * Progressive enhancement: a tiny inline script in <head> decides whether the
 * intro plays (nothing stored yet this session, no reduced-motion preference)
 * and adds the class "riad-intro-on" on <html>. Without JavaScript that class
 * never exists, so the overlay stays hidden and the page is untouched. This
 * file closes the overlay: when its CSS animation ends, on the "Skip" button,
 * or on Escape. While it is open the page behind it is inert (no focus, no
 * clicks), and the skip button is focused so the keyboard works at once.
 *
 * No dependency: plain DOM, no Drupal behaviors needed.
 */
(function () {
  'use strict';

  var root = document.documentElement;
  var overlay = document.querySelector('[data-riad-intro]');
  var page = document.getElementById('page-wrapper');
  if (!overlay || !root.classList.contains('riad-intro-on')) {
    return;
  }

  try {
    sessionStorage.setItem('riadIntro', '1');
  }
  catch (e) {
    // Storage blocked: the intro may replay on the next visit, nothing else.
  }

  var skip = overlay.querySelector('[data-riad-intro-skip]');
  var closed = false;

  function close() {
    if (closed) {
      return;
    }
    closed = true;
    root.classList.remove('riad-intro-on');
    if (page) {
      page.removeAttribute('inert');
    }
    document.removeEventListener('keydown', onKey);
  }

  function onKey(event) {
    if (event.key === 'Escape') {
      close();
    }
  }

  if (page) {
    page.setAttribute('inert', '');
  }
  document.addEventListener('keydown', onKey);
  overlay.addEventListener('animationend', function (event) {
    if (event.animationName === 'riad-intro-out') {
      close();
    }
  });
  if (skip) {
    skip.addEventListener('click', close);
    skip.focus();
  }
  // Safety net if the animation event never fires.
  window.setTimeout(close, 1900);
})();
