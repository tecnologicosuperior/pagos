// Muestra un SweetAlert2 mediante el evento del paquete sweetalert2/laravel, que carga Swal (layout: @include('sweetalert2::index')).
const mostrarSwal = (opciones) => window.dispatchEvent(new CustomEvent('sweetalert2-message', { detail: opciones }))

// Aviso breve en la esquina superior, como los toasts del paquete.
const mostrarToast = (icono, titulo) => mostrarSwal({
    toast: true,
    position: 'top-end',
    icon: icono,
    titleText: titulo,
    showConfirmButton: false,
    timer: 4000,
    timerProgressBar: true,
})

$wire.on('confirmarReenvio', ({ entrega, texto }) => {
    let confirmado = false

    mostrarSwal({
        icon: 'question',
        title: 'Reenviar entrega',
        text: texto,
        showCloseButton: true,
        showCancelButton: true,
        confirmButtonText: 'Reenviar',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
            confirmado = true
        },
        // El reenvío se ejecuta al cerrarse la confirmación para que su aviso no la reemplace a medio cerrar.
        didClose: () => {
            if (confirmado) {
                $wire.reenviar(entrega)
            }
        },
    })
})

$wire.on('reenvioProgramado', ({ titulo }) => mostrarToast('success', titulo))

$wire.on('errorTransaction', ({ title }) => mostrarToast('error', title ?? 'Ocurrió un error al realizar la transacción.'))

$wire.on('errorAuth', () => mostrarToast('error', 'No tiene permisos para realizar esta acción.'))
