$(document).ready(function() {
    // Lógica para el modal de Añadir/Editar Videojuego
    $('#addEditVideojuegoModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); // Botón que activó el modal
        var action = button.data('action'); // Extraer información de los atributos data-*

        var modal = $(this);
        var form = modal.find('#videojuegoForm');
        var modalTitle = modal.find('.modal-title');
        var submitBtn = modal.find('#submitBtn');

        // Limpiar el formulario
        form[0].reset();
        $('#videojuegoId').val('');
        $('#id_genero').val(''); // Resetear el select de género

        if (action === 'create') {
            modalTitle.text('Añadir Nuevo Videojuego');
            submitBtn.text('Guardar');
            $('#formAction').val('create');
        } else if (action === 'edit') {
            modalTitle.text('Editar Videojuego');
            submitBtn.text('Actualizar');
            $('#formAction').val('edit');

            var id = button.data('id');
            var nombre = button.data('nombre');
            var descripcion = button.data('descripcion');
            var generoId = button.data('genero-id');

            $('#videojuegoId').val(id);
            $('#nombre').val(nombre);
            $('#descripcion').val(descripcion);
            $('#id_genero').val(generoId); // Establecer el valor del select
        }
    });

    // Lógica para el modal de Eliminar Videojuego
    $('#deleteVideojuegoModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var id = button.data('id');
        var nombre = button.data('nombre');

        var modal = $(this);
        modal.find('#deleteVideojuegoId').val(id);
        modal.find('#deleteVideojuegoNombre').text(nombre);
    });
});