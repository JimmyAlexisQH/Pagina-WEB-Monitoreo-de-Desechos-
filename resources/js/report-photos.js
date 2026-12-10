document.querySelectorAll('[data-photo-composer]').forEach((composer) => {
    const form = composer.closest('form');
    const input = composer.querySelector('[data-photo-input]');
    const galleryPicker = composer.querySelector('[data-gallery-picker]');
    const previews = composer.querySelector('[data-photo-previews]');
    const feedback = composer.querySelector('[data-photo-feedback]');
    const cameraPanel = composer.querySelector('[data-camera-panel]');
    const video = composer.querySelector('[data-camera-video]');
    const capturedPreview = composer.querySelector('[data-camera-captured]');
    const captureButton = composer.querySelector('[data-camera-capture]');
    const retakeButton = composer.querySelector('[data-camera-retake]');
    const acceptButton = composer.querySelector('[data-camera-accept]');
    const maxPhotos = Number(composer.dataset.maxPhotos) || 3;
    const maxBytes = Number(composer.dataset.maxBytes) || 5 * 1024 * 1024;
    const acceptedTypes = new Set(['image/jpeg', 'image/png', 'image/webp']);
    let selectedFiles = [...(input?.files || [])];
    let stream = null;
    let capturedBlob = null;
    let capturedUrl = null;
    let lastCameraTrigger = null;
    let cameraRequest = 0;

    const announce = (text, isError = false) => {
        feedback.textContent = text;
        feedback.classList.toggle('photo-feedback--error', isError);
    };

    const stopCamera = () => {
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.srcObject = null;
    };

    const clearCapture = () => {
        capturedBlob = null;
        if (capturedUrl) URL.revokeObjectURL(capturedUrl);
        capturedUrl = null;
        capturedPreview.removeAttribute('src');
        capturedPreview.hidden = true;
        video.hidden = false;
        captureButton.hidden = false;
        retakeButton.hidden = true;
        acceptButton.hidden = true;
    };

    const syncInput = () => {
        const transfer = new DataTransfer();
        selectedFiles.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
    };

    const renderPreviews = () => {
        previews.replaceChildren();
        selectedFiles.forEach((file, index) => {
            const item = document.createElement('li');
            item.className = 'photo-preview';
            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = `Vista previa ${index + 1}: ${file.name || 'fotografía capturada'}`;
            image.className = 'photo-preview__image';
            image.onload = () => URL.revokeObjectURL(image.src);
            image.onerror = () => URL.revokeObjectURL(image.src);
            const details = document.createElement('div');
            details.className = 'photo-preview__details';
            const name = document.createElement('span');
            name.className = 'photo-preview__name';
            name.textContent = file.name || `Fotografía ${index + 1}`;
            const size = document.createElement('span');
            size.className = 'photo-preview__size';
            size.textContent = `${(file.size / (1024 * 1024)).toFixed(2)} MB`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'photo-remove';
            remove.textContent = 'Eliminar';
            remove.setAttribute('aria-label', `Eliminar ${file.name || `fotografía ${index + 1}`}`);
            remove.addEventListener('click', () => {
                selectedFiles.splice(index, 1);
                syncInput();
                renderPreviews();
                announce(`Fotografía eliminada. ${selectedFiles.length} de ${maxPhotos} seleccionadas.`);
            });
            details.append(name, size, remove);
            item.append(image, details);
            previews.append(item);
        });
    };

    const addFiles = (files) => {
        const accepted = [];
        for (const file of files) {
            if (!acceptedTypes.has(file.type)) {
                announce(`${file.name || 'El archivo'} no parece ser JPEG, PNG o WebP.`, true);
                continue;
            }
            if (file.size > maxBytes) {
                announce(`${file.name || 'La fotografía'} supera el tamaño máximo permitido.`, true);
                continue;
            }
            const duplicate = selectedFiles.some((existing) => existing.name === file.name
                && existing.size === file.size
                && existing.lastModified === file.lastModified);
            if (!duplicate) accepted.push(file);
        }

        const available = maxPhotos - selectedFiles.length;
        selectedFiles.push(...accepted.slice(0, Math.max(0, available)));
        syncInput();
        renderPreviews();
        if (accepted.length > available) {
            announce(`Puedes adjuntar hasta ${maxPhotos} fotografías; algunas no se agregaron.`, true);
        } else if (accepted.length) {
            announce(`${selectedFiles.length} de ${maxPhotos} fotografías seleccionadas.`);
        }
    };

    composer.querySelector('[data-gallery-open]').addEventListener('click', () => galleryPicker.click());
    galleryPicker.addEventListener('change', () => {
        addFiles([...galleryPicker.files]);
        galleryPicker.value = '';
    });

    const openCamera = async (trigger) => {
        if (selectedFiles.length >= maxPhotos) {
            announce(`Ya alcanzaste el límite de ${maxPhotos} fotografías. Elimina una antes de agregar otra.`, true);
            return;
        }
        lastCameraTrigger = trigger;
        const requestId = ++cameraRequest;
        cameraPanel.hidden = false;
        composer.querySelector('[data-camera-title]').textContent = 'Solicitando permiso para usar la cámara…';
        if (!window.isSecureContext) {
            announce('La cámara requiere una conexión segura (HTTPS o localhost). Puedes seleccionar una fotografía de la galería.', true);
            composer.querySelector('[data-camera-title]').textContent = 'Cámara no disponible en esta conexión';
            return;
        }
        if (!navigator.mediaDevices?.getUserMedia) {
            announce('Este navegador no admite acceso a la cámara. Puedes seleccionar una fotografía de la galería.', true);
            composer.querySelector('[data-camera-title]').textContent = 'Cámara no compatible';
            return;
        }
        try {
            const requestedStream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: { facingMode: { ideal: 'environment' } },
            });
            if (requestId !== cameraRequest || cameraPanel.hidden) {
                requestedStream.getTracks().forEach((track) => track.stop());
                return;
            }
            stream = requestedStream;
            video.srcObject = stream;
            composer.querySelector('[data-camera-title]').textContent = 'Encuadra la imagen y captura cuando estés listo';
            announce('La cámara está activa. No se guardará ninguna foto hasta que la aceptes y envíes el formulario.');
            await video.play();
            captureButton.focus();
        } catch (error) {
            if (requestId !== cameraRequest) return;
            stopCamera();
            const denied = error?.name === 'NotAllowedError' || error?.name === 'SecurityError';
            composer.querySelector('[data-camera-title]').textContent = denied ? 'Permiso de cámara no concedido' : 'No se pudo iniciar la cámara';
            announce(denied
                ? 'No se concedió permiso para la cámara. Puedes permitirlo en el navegador o seleccionar una foto de la galería.'
                : 'No se encontró una cámara disponible o está en uso. Puedes seleccionar una foto de la galería.', true);
        }
    };

    const closeCamera = (restoreFocus = true) => {
        cameraRequest += 1;
        stopCamera();
        clearCapture();
        cameraPanel.hidden = true;
        if (restoreFocus) lastCameraTrigger?.focus();
    };

    composer.querySelector('[data-camera-open]').addEventListener('click', (event) => openCamera(event.currentTarget));
    composer.querySelector('[data-camera-close]').addEventListener('click', () => closeCamera());

    captureButton.addEventListener('click', () => {
        if (!video.videoWidth || !video.videoHeight) {
            announce('Espera a que la cámara muestre la vista previa antes de capturar.', true);
            return;
        }
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d')?.drawImage(video, 0, 0);
        canvas.toBlob((blob) => {
            if (!blob) {
                announce('No se pudo preparar la fotografía. Inténtalo de nuevo.', true);
                return;
            }
            if (blob.size > maxBytes) {
                announce('La captura supera el tamaño máximo permitido. Repite la captura con menor resolución o usa una imagen más pequeña.', true);
                return;
            }
            capturedBlob = blob;
            capturedUrl = URL.createObjectURL(blob);
            capturedPreview.src = capturedUrl;
            capturedPreview.hidden = false;
            video.hidden = true;
            captureButton.hidden = true;
            retakeButton.hidden = false;
            acceptButton.hidden = false;
            announce('Revisa la captura. Puedes repetirla o aceptarla para adjuntarla al formulario.');
            retakeButton.focus();
        }, 'image/jpeg', 0.9);
    });

    retakeButton.addEventListener('click', () => {
        clearCapture();
        announce('Vista en vivo activa. Puedes repetir la captura.');
        captureButton.focus();
    });

    acceptButton.addEventListener('click', () => {
        if (selectedFiles.length >= maxPhotos) {
            announce(`Ya alcanzaste el límite de ${maxPhotos} fotografías. Elimina una antes de agregar otra.`, true);
            return;
        }
        if (!capturedBlob) return;
        const file = new File([capturedBlob], `captura-${Date.now()}.jpg`, { type: 'image/jpeg', lastModified: Date.now() });
        addFiles([file]);
        closeCamera();
        composer.querySelector('[data-camera-open]').focus();
    });

    form?.addEventListener('submit', () => closeCamera(false));
    window.addEventListener('pagehide', () => closeCamera(false), { once: true });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && !cameraPanel.hidden) closeCamera(false);
    });
    renderPreviews();
});
