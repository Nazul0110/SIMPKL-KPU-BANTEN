(function () {
    'use strict';
    const form = document.getElementById('submission-form');
    if (!form) return;
    const kind = form.elements.namedItem('jenis');
    const institution = document.getElementById('submission-institution-label');
    const file = form.elements.namedItem('surat_pengantar');
    const status = document.getElementById('submission-file-status');
    const review = document.getElementById('submission-review');
    const reviewData = document.getElementById('submission-review-data');
    const fields = [['nama','Nama lengkap'],['jenis','Jenis kegiatan'],['nis_nim','Nomor induk'],['instansi_pendidikan','Asal instansi'],['jurusan','Jurusan / Program studi'],['whatsapp','WhatsApp utama'],['whatsapp_alternatif','WhatsApp alternatif'],['tanggal_mulai','Tanggal mulai'],['tanggal_selesai','Tanggal selesai'],['surat_pengantar','Surat pengantar']];
    function syncKind() {
        institution.textContent = kind.value === 'PKL' ? 'Asal sekolah' : kind.value === 'Magang' ? 'Asal perguruan tinggi' : 'Asal sekolah / perguruan tinggi';
    }
    function syncFile() {
        const chosen = file.files[0];
        const invalid = chosen && (!/\.pdf$/i.test(chosen.name) || chosen.size > 4 * 1024 * 1024);
        file.setCustomValidity(invalid ? 'Pilih surat pengantar PDF dengan ukuran maksimal 4 MB.' : '');
        status.classList.toggle('sf-file-error', Boolean(invalid));
        status.textContent = invalid ? 'File harus berformat PDF dan maksimal 4 MB.' : chosen ? 'File dipilih: ' + chosen.name : '';
    }
    function syncReview() {
        if (!review.open) return;
        const fragment = document.createDocumentFragment();
        fields.forEach(([name,label]) => {
            const field = form.elements.namedItem(name);
            const dt = document.createElement('dt');
            const dd = document.createElement('dd');
            dt.textContent = name === 'nis_nim' ? (kind.value === 'PKL' ? 'NISN' : kind.value === 'Magang' ? 'NIM' : label) : label;
            dd.textContent = (name === 'surat_pengantar' ? file.files[0]?.name : field.value) || 'Belum diisi';
            fragment.append(dt,dd);
        });
        reviewData.replaceChildren(fragment);
    }
    kind.addEventListener('change',syncKind);
    file.addEventListener('change',syncFile);
    form.addEventListener('input',syncReview);
    form.addEventListener('change',syncReview);
    review.addEventListener('toggle',syncReview);
    review.hidden = false;
    syncKind();
    syncFile();
})();
