(function () {
    const form = document.getElementById('analysisForm');
    if (!form) {
        return;
    }

    const dataField = document.getElementById('data');
    const fileInput = document.getElementById('data_file');
    const fluxSource = document.getElementById('flux_source');
    const fluxStatus = document.getElementById('flux_status');
    const submitButton = document.getElementById('analysisSubmit');

    fileInput.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) {
            return;
        }
        const reader = new FileReader();
        reader.onload = function (event) {
            dataField.value = String(event.target.result || '');
            fluxStatus.textContent = file.name + ' chargé dans les données.';
            fileInput.value = '';
        };
        reader.onerror = function () {
            fluxStatus.textContent = 'Impossible de lire ce fichier.';
            fileInput.value = '';
        };
        reader.readAsText(file, 'UTF-8');
    });

    async function fetchJson(url) {
        const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const result = await response.json().catch(function () { return null; });
        if (!response.ok || !result || !result.success) {
            throw new Error(result && result.message ? result.message : 'Erreur HTTP ' + response.status + '.');
        }
        return result;
    }

    async function loadFluxOptions() {
        fluxSource.disabled = true;
        try {
            const result = await fetchJson('get_flux.php');
            const flows = result.flux || [];
            const labels = { manuel: 'Manuel', sftp: 'SFTP', sql: 'SQL' };
            flows.forEach(function (flux) {
                const count = Number(flux.nb_versions) || 0;
                const option = document.createElement('option');
                option.value = String(flux.id);
                option.textContent = flux.nom + ' · ' + (labels[flux.type] || flux.type) + ' · ' + count + ' version' + (count > 1 ? 's' : '') + (count === 0 ? ' — aucune version' : '');
                option.disabled = count === 0;
                fluxSource.appendChild(option);
            });
            if (flows.length === 0) {
                fluxStatus.textContent = 'Aucun flux disponible dans le module Flux.';
            }
        } catch (error) {
            fluxStatus.textContent = error.message;
        } finally {
            fluxSource.disabled = false;
        }
    }

    fluxSource.addEventListener('change', async function () {
        const fluxId = this.value;
        if (!fluxId) {
            fluxStatus.textContent = '';
            return;
        }
        this.disabled = true;
        fluxStatus.textContent = 'Chargement de la dernière version…';
        try {
            const result = await fetchJson('get_flux_latest_data.php?id=' + encodeURIComponent(fluxId));
            dataField.value = result.data;
            fluxStatus.textContent = result.nom_flux + ' · version ' + result.version + ' chargée dans les données.';
        } catch (error) {
            fluxStatus.textContent = error.message;
        } finally {
            this.disabled = false;
            this.value = '';
        }
    });

    form.addEventListener('submit', function () {
        if (!form.reportValidity()) {
            return;
        }
        submitButton.disabled = true;
        submitButton.textContent = 'Analyse en cours…';
    });

    loadFluxOptions();
})();
