(function () {
    'use strict';

    var MAX_FILE_SIZE = 8 * 1024 * 1024;
    var ALLOWED_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
    var ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    var STATUS_STAGES = [
        'Uploading image...',
        'Sending image to Pixelcut...',
        'Removing background...',
        'Preparing result...'
    ];

    var dropzone = document.getElementById('dropzone');
    var fileInput = document.getElementById('file-input');
    var chooseBtn = document.getElementById('choose-btn');
    var uploadSection = document.getElementById('upload-section');
    var previewSection = document.getElementById('preview-section');
    var previewImage = document.getElementById('preview-image');
    var fileNameEl = document.getElementById('file-name');
    var fileSizeEl = document.getElementById('file-size');
    var clearBtn = document.getElementById('clear-btn');
    var processBtn = document.getElementById('process-btn');
    var processingSection = document.getElementById('processing-section');
    var processingStatus = document.getElementById('processing-status');
    var resultSection = document.getElementById('result-section');
    var originalImage = document.getElementById('original-image');
    var resultImage = document.getElementById('result-image');
    var uploadAnotherBtn = document.getElementById('upload-another-btn');
    var downloadLink = document.getElementById('download-link');
    var errorBanner = document.getElementById('error-banner');
    var errorMessage = document.getElementById('error-message');
    var errorClose = document.getElementById('error-close');

    var selectedFile = null;
    var previewUrl = null;
    var resultPreviewUrl = null;
    var isProcessing = false;
    var statusTimer = null;

    function hide(element) {
        element.classList.add('hidden');
    }

    function show(element) {
        element.classList.remove('hidden');
    }

    function revokeUrl(url) {
        if (url) {
            URL.revokeObjectURL(url);
        }
        return null;
    }

    function formatFileSize(bytes) {
        if (bytes < 1024) {
            return bytes + ' B';
        }
        if (bytes < 1024 * 1024) {
            return (bytes / 1024).toFixed(1) + ' KB';
        }
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function extensionOf(filename) {
        var parts = filename.toLowerCase().split('.');
        return parts.length > 1 ? parts.pop() : '';
    }

    function showError(message) {
        errorMessage.textContent = message;
        show(errorBanner);
        errorBanner.focus && errorBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function clearError() {
        errorMessage.textContent = '';
        hide(errorBanner);
    }

    function setProcessing(active) {
        isProcessing = active;
        processBtn.disabled = active || !selectedFile;
        chooseBtn.disabled = active;
        fileInput.disabled = active;
        dropzone.setAttribute('aria-disabled', active ? 'true' : 'false');
        processingSection.setAttribute('aria-busy', active ? 'true' : 'false');
    }

    function stopStatusCycle() {
        if (statusTimer) {
            window.clearInterval(statusTimer);
            statusTimer = null;
        }
    }

    function startStatusCycle() {
        var index = 0;
        processingStatus.textContent = STATUS_STAGES[0];
        stopStatusCycle();
        statusTimer = window.setInterval(function () {
            index = Math.min(index + 1, STATUS_STAGES.length - 1);
            processingStatus.textContent = STATUS_STAGES[index];
            if (index === STATUS_STAGES.length - 1) {
                stopStatusCycle();
            }
        }, 2400);
    }

    function resetToUpload() {
        stopStatusCycle();
        previewUrl = revokeUrl(previewUrl);
        resultPreviewUrl = null;
        selectedFile = null;
        fileInput.value = '';
        previewImage.removeAttribute('src');
        originalImage.removeAttribute('src');
        resultImage.removeAttribute('src');
        downloadLink.setAttribute('href', '#');
        hide(previewSection);
        hide(processingSection);
        hide(resultSection);
        show(uploadSection);
        setProcessing(false);
        processBtn.disabled = true;
        dropzone.classList.remove('is-dragover');
    }

    function validateFile(file) {
        if (!file) {
            return 'No file is selected.';
        }

        var ext = extensionOf(file.name || '');
        var typeOk = !file.type || ALLOWED_TYPES.indexOf(file.type.toLowerCase()) !== -1;
        var extOk = ALLOWED_EXTENSIONS.indexOf(ext) !== -1;

        if (!typeOk || !extOk) {
            return 'Invalid image format.';
        }

        if (file.size > MAX_FILE_SIZE) {
            return 'File exceeds the 8 MB limit.';
        }

        if (file.size <= 0) {
            return 'The image could not be read.';
        }

        return '';
    }

    function useFile(file) {
        var error = validateFile(file);
        if (error) {
            showError(error);
            return;
        }

        clearError();
        previewUrl = revokeUrl(previewUrl);
        selectedFile = file;
        previewUrl = URL.createObjectURL(file);

        previewImage.src = previewUrl;
        previewImage.alt = 'Preview of ' + file.name;
        fileNameEl.textContent = file.name;
        fileSizeEl.textContent = formatFileSize(file.size);

        hide(resultSection);
        hide(processingSection);
        show(previewSection);
        processBtn.disabled = false;
        processBtn.focus();
    }

    function handleFiles(files) {
        if (!files || !files.length) {
            showError('No file is selected.');
            return;
        }
        useFile(files[0]);
    }

    dropzone.addEventListener('click', function (event) {
        if (isProcessing) {
            return;
        }
        if (event.target === chooseBtn || chooseBtn.contains(event.target)) {
            return;
        }
        fileInput.click();
    });

    chooseBtn.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        if (!isProcessing) {
            fileInput.click();
        }
    });

    fileInput.addEventListener('change', function () {
        handleFiles(fileInput.files);
    });

    ['dragenter', 'dragover'].forEach(function (type) {
        dropzone.addEventListener(type, function (event) {
            event.preventDefault();
            event.stopPropagation();
            if (!isProcessing) {
                dropzone.classList.add('is-dragover');
            }
        });
    });

    ['dragleave', 'drop'].forEach(function (type) {
        dropzone.addEventListener(type, function (event) {
            event.preventDefault();
            event.stopPropagation();
            dropzone.classList.remove('is-dragover');
        });
    });

    dropzone.addEventListener('drop', function (event) {
        if (isProcessing) {
            return;
        }
        handleFiles(event.dataTransfer.files);
    });

    clearBtn.addEventListener('click', function () {
        if (isProcessing) {
            return;
        }
        clearError();
        resetToUpload();
    });

    errorClose.addEventListener('click', clearError);

    processBtn.addEventListener('click', function () {
        if (isProcessing) {
            return;
        }

        if (!selectedFile) {
            showError('No file is selected.');
            return;
        }

        var error = validateFile(selectedFile);
        if (error) {
            showError(error);
            return;
        }

        clearError();
        setProcessing(true);
        hide(resultSection);
        show(processingSection);
        startStatusCycle();

        var formData = new FormData();
        formData.append('image', selectedFile);

        fetch('api/process.php', {
            method: 'POST',
            body: formData
        })
            .then(function (response) {
                return response.text().then(function (text) {
                    var data = null;
                    try {
                        data = text ? JSON.parse(text) : null;
                    } catch (parseError) {
                        data = null;
                    }
                    return { ok: response.ok, data: data };
                });
            })
            .then(function (result) {
                stopStatusCycle();

                if (!result.data || typeof result.data !== 'object') {
                    showError('Background removal failed. Please try again.');
                    hide(processingSection);
                    setProcessing(false);
                    return;
                }

                if (!result.data.success || !result.data.result) {
                    showError(result.data.message || 'Background removal failed. Please try again.');
                    hide(processingSection);
                    setProcessing(false);
                    return;
                }

                processingStatus.textContent = 'Complete';
                resultPreviewUrl = 'api/download.php?id=' + encodeURIComponent(result.data.result) + '&view=1';
                originalImage.src = previewUrl;
                originalImage.alt = 'Original image: ' + selectedFile.name;
                resultImage.src = resultPreviewUrl;
                resultImage.alt = 'Background removed result for ' + selectedFile.name;
                downloadLink.href = 'api/download.php?id=' + encodeURIComponent(result.data.result);

                hide(processingSection);
                hide(uploadSection);
                hide(previewSection);
                show(resultSection);
                setProcessing(false);
                processBtn.disabled = true;
                downloadLink.focus();
            })
            .catch(function () {
                stopStatusCycle();
                hide(processingSection);
                setProcessing(false);
                showError('The image upload failed.');
            });
    });

    uploadAnotherBtn.addEventListener('click', function () {
        clearError();
        resetToUpload();
        chooseBtn.focus();
    });

    window.addEventListener('beforeunload', function () {
        revokeUrl(previewUrl);
    });
})();
