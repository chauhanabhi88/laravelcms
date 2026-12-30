{{--
    custom.js of the classic admin turns every ".formated-textarea" into an editor before Alpine
    starts. This connects that editor to the state of the form, and starts one itself for a field
    that appears later. Without Summernote the plain text area still works.
--}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        class="fi-unscoped"
        x-data="{
            state: $wire.$entangle(@js($getStatePath())),

            init() {
                const input = this.$refs.input;
                const editor = window.jQuery?.fn.summernote ? window.jQuery(input) : null;

                if (editor && ! editor.next('.note-editor').length) {
                    editor.summernote({
                        height: 300,
                        callbacks: { onImageUpload: (images) => window.uploadImage(images[0], input) },
                    });
                }

                const show = (html) => editor ? editor.summernote('code', html ?? '') : (input.value = html ?? '');
                const shown = () => editor ? editor.summernote('code') : input.value;

                show(this.state);

                editor?.on('summernote.change', (event, html) => (this.state = html));

                // The code view and the plain text area.
                this.$root.addEventListener('input', (event) => {
                    if (event.target.matches(editor ? '.note-codable' : 'textarea')) {
                        this.state = event.target.value;
                    }
                });

                this.$watch('state', (html) => (html ?? '') === shown() || show(html));
            },
        }"
    >
        <textarea x-ref="input" id="{{ $getId() }}" class="form-control formated-textarea" rows="12" @disabled($isDisabled())></textarea>
    </div>
</x-dynamic-component>
