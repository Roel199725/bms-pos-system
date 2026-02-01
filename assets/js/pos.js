document.addEventListener("DOMContentLoaded", function() {
    const searchBox = document.getElementById("search-box");
    const searchResults = document.getElementById("search-results");
    const itemIdInput = document.getElementById("item_id");
    const itemTypeInput = document.getElementById("item_type");
    const qtyInput = document.getElementById("qty");
    const totalInput = document.getElementById("total");
    const confirmButton = document.querySelector("form button");

    let selectedItem = null;

    searchBox.addEventListener("input", function() {
        const searchTerm = searchBox.value.trim();
        if (searchTerm.length < 2) {
            searchResults.innerHTML = "";
            return;
        }

        fetch(`../api/search_products.php?term=${encodeURIComponent(searchTerm)}`)
            .then(res => res.json())
            .then(data => {
                searchResults.innerHTML = "";
                data.forEach(item => {
                    const itemDiv = document.createElement("div");
                    itemDiv.classList.add("search-result-item");
                    itemDiv.dataset.itemId = item.id;
                    itemDiv.dataset.itemType = item.type;
                    itemDiv.dataset.price = item.price;
                    
                    const imageUrl = item.image ? `../${item.image}` : '../uploads/default.png';

                    itemDiv.innerHTML = `
                        <img src="${imageUrl}" alt="${item.name}" width="50">
                        <div class="item-details">
                            <strong>${item.name}</strong> (${item.item_number})<br>
                            <span>${item.brand} - ₱${item.price}</span>
                        </div>
                    `;
                    itemDiv.addEventListener("click", function() {
                        selectedItem = {
                            id: item.id,
                            type: item.type,
                            price: item.price
                        };
                        itemIdInput.value = item.id;
                        itemTypeInput.value = item.type;
                        searchBox.value = `${item.name} (${item.item_number})`;
                        searchResults.innerHTML = "";
                        confirmButton.disabled = false;
                        updateTotal();
                    });
                    searchResults.appendChild(itemDiv);
                });
            })
            .catch(error => {
                console.error('Error searching items:', error);
                searchResults.innerHTML = '<p>Error loading results.</p>';
            });
    });

    qtyInput.addEventListener("input", updateTotal);

    function updateTotal() {
        const qty = parseInt(qtyInput.value, 10);
        if (selectedItem && qty > 0) {
            const total = selectedItem.price * qty;
            totalInput.value = "₱" + total.toFixed(2);
        } else {
            totalInput.value = "₱0.00";
        }
    }
});
