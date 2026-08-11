// assets/js/app.js
document.addEventListener('DOMContentLoaded', function () {
    
    // Dark mode toggle
    const themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            const icon = themeToggle.querySelector('i');
            if (document.body.classList.contains('dark-mode')) {
                icon.classList.replace('fa-moon', 'fa-sun');
            } else {
                icon.classList.replace('fa-sun', 'fa-moon');
            }
        });
    }

    // Wizard Logic
    let currentStep = 1;
    let fileAData = null;
    let fileBData = null;

    const nextBtn = document.getElementById('next-btn');
    const prevBtn = document.getElementById('prev-btn');
    const compareBtn = document.getElementById('compare-btn');

    if (nextBtn) {
        nextBtn.addEventListener('click', () => goToStep(currentStep + 1));
    }
    if (prevBtn) {
        prevBtn.addEventListener('click', () => goToStep(currentStep - 1));
    }
    if (compareBtn) {
        compareBtn.addEventListener('click', runComparison);
    }

    function goToStep(step) {
        if (step === 2 && !fileAData) {
            Swal.fire('Error', 'Please upload File A first.', 'error');
            return;
        }
        if (step === 3 && !fileBData) {
            Swal.fire('Error', 'Please upload File B first.', 'error');
            return;
        }
        if (step === 4) {
            generateMappingUI();
        }

        document.querySelectorAll('.wizard-step').forEach(el => el.classList.remove('active'));
        document.getElementById(`step-${step}`).classList.add('active');
        
        currentStep = step;
        
        if (prevBtn) prevBtn.style.display = step === 1 ? 'none' : 'inline-block';
        if (nextBtn) nextBtn.style.display = step >= 4 ? 'none' : 'inline-block';
        if (compareBtn) compareBtn.style.display = step === 4 ? 'inline-block' : 'none';
    }

    // File Upload handling
    function handleUpload(inputId, isFileA) {
        const fileInput = document.getElementById(inputId);
        if (!fileInput.files.length) return;

        const formData = new FormData();
        formData.append(isFileA ? 'file_a' : 'file_b', fileInput.files[0]);

        Swal.fire({
            title: 'Uploading...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        fetch('includes/ajax_upload.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.text())
        .then(text => {
            Swal.close();
            let data;
            try {
                data = JSON.parse(text);
            } catch (err) {
                Swal.fire('Error', 'Invalid server response. First 100 chars: ' + text.substring(0, 100), 'error');
                console.error("Raw response:", text);
                return;
            }

            if (data.success) {
                if (isFileA) {
                    fileAData = data;
                    document.getElementById('file-a-status').innerHTML = `<span class="text-success"><i class="fas fa-check-circle"></i> Uploaded: ${fileInput.files[0].name}</span>`;
                } else {
                    fileBData = data;
                    document.getElementById('file-b-status').innerHTML = `<span class="text-success"><i class="fas fa-check-circle"></i> Uploaded: ${fileInput.files[0].name}</span>`;
                }
                Swal.fire('Success', 'File uploaded and parsed successfully!', 'success');
            } else {
                Swal.fire('Error', data.message + (data.stray ? "\nDetails: " + data.stray : ""), 'error');
            }
        })
        .catch(err => {
            Swal.close();
            Swal.fire('Error', 'Network error occurred during upload: ' + err.toString(), 'error');
        });
    }

    const fileAInput = document.getElementById('upload-a');
    if (fileAInput) {
        fileAInput.addEventListener('change', () => handleUpload('upload-a', true));
    }
    const fileBInput = document.getElementById('upload-b');
    if (fileBInput) {
        fileBInput.addEventListener('change', () => handleUpload('upload-b', false));
    }

    // Generate Mapping UI
    function generateMappingUI() {
        const container = document.getElementById('mapping-container');
        if (!container) return;
        
        container.innerHTML = '';
        
        const headersA = fileAData.headers;
        const headersB = fileBData.headers;
        
        let html = '<div class="row mb-3 font-weight-bold"><div class="col-4">File A Column</div><div class="col-4">File B Column</div><div class="col-3">Match Type</div><div class="col-1"></div></div>';
        
        // Add initial row
        html += createMappingRow(headersA, headersB, 0);
        
        container.innerHTML = html;
        
        document.getElementById('add-rule-btn').addEventListener('click', () => {
            const index = container.querySelectorAll('.mapping-row').length;
            container.insertAdjacentHTML('beforeend', createMappingRow(headersA, headersB, index));
        });
    }
    
    function createMappingRow(headersA, headersB, index) {
        let selA = `<select class="form-select map-a" name="map_a[]">`;
        headersA.forEach(h => selA += `<option value="${h}">${h}</option>`);
        selA += `</select>`;
        
        let selB = `<select class="form-select map-b" name="map_b[]">`;
        headersB.forEach(h => selB += `<option value="${h}">${h}</option>`);
        selB += `</select>`;
        
        return `
            <div class="row mb-2 mapping-row align-items-center" id="rule-${index}">
                <div class="col-4">${selA}</div>
                <div class="col-4">${selB}</div>
                <div class="col-3">
                    <select class="form-select map-type" name="map_type[]">
                        <option value="string">String (Name/Email)</option>
                        <option value="ic">IC Number</option>
                    </select>
                </div>
                <div class="col-1">
                    ${index > 0 ? `<button type="button" class="btn btn-sm btn-danger remove-rule" onclick="document.getElementById('rule-${index}').remove()"><i class="fas fa-times"></i></button>` : ''}
                </div>
            </div>
        `;
    }

    // Run Comparison
    function runComparison() {
        const rules = [];
        document.querySelectorAll('.mapping-row').forEach(row => {
            rules.push({
                a: row.querySelector('.map-a').value,
                b: row.querySelector('.map-b').value,
                type: row.querySelector('.map-type').value
            });
        });

        const mode = document.getElementById('match-mode').value;

        const formData = new FormData();
        formData.append('filename_a', fileAData.filename);
        formData.append('filename_b', fileBData.filename);
        formData.append('mode', mode);
        formData.append('rules', JSON.stringify(rules));

        Swal.fire({
            title: 'Comparing Data...',
            html: 'This may take a moment depending on file size.',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        fetch('includes/ajax_compare.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.text())
        .then(text => {
            let data;
            try {
                data = JSON.parse(text);
            } catch (err) {
                Swal.fire('Error', 'Invalid server response. First 100 chars: ' + text.substring(0, 100), 'error');
                console.error("Raw response:", text);
                return;
            }

            if (data.success) {
                Swal.fire({
                    title: 'Comparison Complete!',
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = `results.php?id=${data.comparison_id}`;
                });
            } else {
                Swal.fire('Error', data.message + (data.stray ? "\nDetails: " + data.stray : ""), 'error');
            }
        })
        .catch(err => {
            Swal.fire('Error', 'Network error occurred during comparison: ' + err.toString(), 'error');
        });
    }
});
