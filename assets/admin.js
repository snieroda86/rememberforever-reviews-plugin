jQuery(document).ready(function ($) {
    let frame;

    $('#sgs-select-images').on('click', function (e) {
        e.preventDefault();

        if (frame) {
            frame.open();
            return;
        }

        frame = wp.media({
            title: 'Wybierz obrazki',
            button: { text: 'Użyj obrazków' },
            multiple: true,
            library: { type: 'image' }
        });

        frame.on('select', function () {
            const selection = frame.state().get('selection');
            let preview = $('#sgs-preview').html('');

            $('#sgs-preview').addClass('sgs-padding');

            selection.each(function (attachment) {
                attachment = attachment.toJSON();

                let imageUrl =
                    attachment.sizes?.thumbnail?.url ||
                    attachment.sizes?.medium?.url ||
                    attachment.url;

                preview.append(`
                    <div class="sgs-image" data-id="${attachment.id}">
                        <span class="sgs-remove">&times;</span>
                        <img src="${imageUrl}">
                    </div>
                `);
            });

            updateHiddenFields();
        });

        frame.open();
    });

    // Delete image
    $('#sgs-preview').on('click', '.sgs-remove', function () {
        $(this).closest('.sgs-image').remove();
        updateHiddenFields();
    });

    function updateHiddenFields() {
        let ids = [];

        $('#sgs-preview .sgs-image').each(function () {
            ids.push($(this).data('id'));
        });

        // $('#sgs-image-ids').val(ids.join(','));
        $('#sgs-images-field').val(ids.join(','));
    }
});
