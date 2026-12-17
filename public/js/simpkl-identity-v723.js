(function () {
    const kind = document.getElementById('identity-jenis');
    const number = document.getElementById('identity-number');
    const label = document.getElementById('identity-label');
    const help = document.getElementById('identity-help');
    if (!kind || !number || !label || !help) return;
    function sync() {
        const pkl = kind.value === 'PKL';
        const magang = kind.value === 'Magang';
        label.textContent = pkl ? 'NISN' : magang ? 'NIM' : 'NIM / NISN';
        number.maxLength = pkl ? 10 : 50;
        number.inputMode = pkl ? 'numeric' : 'text';
        number.placeholder = pkl ? 'Masukkan 10 digit NISN' : magang ? 'Masukkan NIM' : 'Nomor induk';
        if (pkl) number.setAttribute('pattern', '[0-9]{10}');
        else number.removeAttribute('pattern');
        help.textContent = pkl ? 'Gunakan NISN, bukan NIS sekolah.' : magang ? 'Gunakan NIM resmi dari perguruan tinggi.' : 'Magang: NIM. PKL: NISN 10 digit.';
    }
    kind.addEventListener('change', sync);
    sync();
})();
