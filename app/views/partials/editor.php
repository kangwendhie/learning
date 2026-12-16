<?php /* $name, $value, $placeholder */ ?>
<div class="editor" data-editor>
  <div class="editor-toolbar">
    <button type="button" data-cmd="formatBlock" data-val="H2" title="Judul">H2</button>
    <button type="button" data-cmd="formatBlock" data-val="H3" title="Subjudul">H3</button>
    <button type="button" data-cmd="formatBlock" data-val="P" title="Paragraf">¶</button>
    <span class="sep"></span>
    <button type="button" data-cmd="bold" title="Tebal"><b>B</b></button>
    <button type="button" data-cmd="italic" title="Miring"><i>I</i></button>
    <button type="button" data-cmd="underline" title="Garis bawah"><u>U</u></button>
    <button type="button" data-cmd="strikeThrough" title="Coret"><s>S</s></button>
    <span class="sep"></span>
    <button type="button" data-cmd="insertUnorderedList" title="Daftar"><?= icon('list') ?></button>
    <button type="button" data-cmd="insertOrderedList" title="Daftar bernomor">1.</button>
    <button type="button" data-cmd="formatBlock" data-val="BLOCKQUOTE" title="Kutipan">❝</button>
    <button type="button" data-cmd="formatBlock" data-val="PRE" title="Kode">&lt;/&gt;</button>
    <span class="sep"></span>
    <button type="button" data-cmd="createLink" title="Tautan"><?= icon('link') ?></button>
    <button type="button" data-cmd="insertImage" title="Gambar dari URL"><?= icon('image') ?></button>
    <button type="button" data-cmd="embed" title="Sematkan video/slide"><?= icon('video') ?></button>
    <span class="sep"></span>
    <button type="button" data-cmd="removeFormat" title="Hapus format"><?= icon('x') ?></button>
    <button type="button" data-cmd="undo" title="Urungkan">↶</button>
    <button type="button" data-cmd="redo" title="Ulangi">↷</button>
  </div>
  <div class="editor-content prose" contenteditable="true" data-placeholder="<?= e($placeholder ?? 'Tulis konten di sini…') ?>"></div>
  <textarea name="<?= e($name) ?>" hidden><?= e($value ?? '') ?></textarea>
</div>
