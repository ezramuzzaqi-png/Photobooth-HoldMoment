{{-- resources/views/admin/templates/strip-form.blade.php
     Bungkus dengan layout admin kamu (@extends / @section) --}}
<div style="max-width:560px;margin:auto;font-family:sans-serif">
  <h2>Tambah Template Baru</h2>

  <form id="f" enctype="multipart/form-data">
    @csrf
    <p><label>Nama template<br>
      <input type="text" name="name" required style="width:100%"></label></p>
    <p><label>Frame PNG (lubang harus transparan, 4 atau 6 lubang)<br>
      <input type="file" name="frame" accept="image/png" required></label></p>
    <button type="button" id="btn-check">Cek frame</button>
  </form>

  <p id="msg" style="margin-top:12px"></p>

  <div id="result" hidden>
    <div id="stage" style="position:relative;line-height:0;border:1px solid #ccc;
         background:repeating-conic-gradient(#ddd 0% 25%,#fff 0% 50%) 0 0/16px 16px">
      <img id="img" style="width:100%">
    </div>
    <p id="info"></p>
    <button type="button" id="btn-save">Simpan template</button>
  </div>
</div>

<script>
const $ = id => document.getElementById(id);
const csrf = document.querySelector('input[name=_token]').value;
let current = null;

function say(t, bad) { $('msg').textContent = t; $('msg').style.color = bad ? '#b00020' : '#0a7a2f'; }

$('btn-check').onclick = async () => {
  const fd = new FormData($('f'));
  say('Memeriksa frame...'); $('result').hidden = true;
  const res = await fetch("{{ route('admin.strip.preview') }}",
    { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
  const j = await res.json();
  if (!res.ok) return say(j.error || j.message || 'Gagal memeriksa frame.', true);

  current = j;
  $('img').src = URL.createObjectURL($('f').frame.files[0]);
  document.querySelectorAll('.slot').forEach(e => e.remove());
  j.slots.forEach((s, i) => {
    const d = document.createElement('div');
    d.className = 'slot';
    d.textContent = i + 1;
    d.style.cssText = `position:absolute;left:${s.x*100}%;top:${s.y*100}%;width:${s.w*100}%;height:${s.h*100}%;
      border:2px solid #e11;box-sizing:border-box;color:#e11;font:bold 18px sans-serif;
      display:flex;align-items:center;justify-content:center;line-height:1`;
    $('stage').appendChild(d);
  });
  $('info').textContent = `Terdeteksi ${j.slots.length} lubang -> layout ${j.layout}`
    + (j.exists ? ' (template dengan nama ini sudah ada, akan DIPERBARUI)' : ' (template baru)');
  $('result').hidden = false; say('');
};

$('btn-save').onclick = async () => {
  const fd = new FormData();
  fd.append('_token', csrf);
  fd.append('name', current.name);
  fd.append('slug', current.slug);
  say('Menyimpan...');
  const res = await fetch("{{ route('admin.strip.store') }}",
    { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
  const j = await res.json();
  if (!res.ok) return say(j.error || j.message || 'Gagal menyimpan.', true);
  say(j.message); $('result').hidden = true; $('f').reset();
};
</script>