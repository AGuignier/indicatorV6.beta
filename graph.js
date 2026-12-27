const graphes = [
    {titre: "Test 1", description: "Description 1", lien_imagegraph: "test1.png"},
    {titre: "Test 2", description: "Description 2", lien_imagegraph: "test2.png"}
];

let listHTML = '<div class="graph-list">';
graphes.forEach(graphe => {
    listHTML += `<div class="graph-item" onclick="selectGraph(this, '${graphe.lien_imagegraph}')">${graphe.titre} (${graphe.description})</div>`;
});
listHTML += '</div>';
container.innerHTML = listHTML;