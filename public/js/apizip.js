function loadDoc() {
    var zip_code = document.getElementById('zip_code');
    if (!zip_code) return;
    var cleanZip = zip_code.value.replace(/\D/g, '');
    if (cleanZip.length !== 5) return;

    var select = document.getElementById('city');
    if (!select) return;
    select.textContent = '';

    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function () {
        if (this.readyState === 4 && this.status === 200) {
            try {
                var arrayJson = JSON.parse(this.response);
                if (!Array.isArray(arrayJson)) return;
                arrayJson.forEach(function (element) {
                    var nodeOption = document.createElement('option');
                    nodeOption.value = element.nomCommune;
                    nodeOption.textContent = element.nomCommune;
                    select.appendChild(nodeOption);
                });
            } catch (e) {
                console.error(e);
            }
        }
    };
    xhttp.open('GET', 'https://apicarto.ign.fr/api/codes-postaux/communes/' + encodeURIComponent(cleanZip), true);
    xhttp.send();
}
