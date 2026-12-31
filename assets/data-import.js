(function () {
    async function request(url, options) {
        const response = await fetch(url, options);
        const result = await response.json().catch(function () { return null; });
        if (!response.ok || !result || result.success !== true) {
            throw new Error(result && result.message ? result.message : 'Erreur HTTP ' + response.status + '.');
        }
        return result;
    }

    async function importFile(file) {
        const tokenResult = await request('import_data.php?csrf=1', {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        });
        const body = new FormData();
        body.append('fichier', file);
        return request('import_data.php', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-Token': tokenResult.csrf_token
            },
            credentials: 'same-origin',
            body: body
        });
    }

    window.DataImport = { importFile: importFile };
})();
