<a href="{{ route('admin.register-patient.edit', ['register_patient' => $register_patient['id']]) }}" class="btn btn-warning btn-sm" style="margin-top: 5px;">Ubah</a>
<button href="{{ route('admin.register-patient.destroy', ['register_patient' => $register_patient['id']]) }}" class="btn btn-danger btn-sm" id="delete" style="margin-top: 5px;">Hapus</button>

<script src="{{ asset('vendor/sweetalert/sweetalert.all.js') }}"></script>
<script>
    $('button#delete').on('click', function(e){
        e.preventDefault();
        var href = $(this).attr('href');

        Swal.fire({
            title: 'Apakah kamu yakin hapus data ini?',
            text: "Data yang sudah dihapus tidak bisa dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus saja!'
            }).then((result) => {
            if (result.value) {
                document.getElementById('deleteForm').action = href;
                document.getElementById('deleteForm').submit();

                Swal.fire(
                'Terhapus!',
                'Data kamu berhasil dihapus.',
                'success'
                )
            }
        })
    })
</script>
