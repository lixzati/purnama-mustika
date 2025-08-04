function submitOrder() {
    const items = []; // Array to store selected order items

    // Loop through each menu item block
    document.querySelectorAll(".item").forEach((div) => {
        const quantity = parseInt(div.querySelector("input[type='number']").value); // Get quantity

        if (quantity > 0) { // Only process if quantity is greater than 0
            items.push({
                name: div.getAttribute("data-name"), // Item name (e.g., Nasi Lemak)
                type: div.getAttribute("data-type"), // Item type (e.g., food or drink)
                quantity: quantity, // Quantity ordered
                unitPrice: parseFloat(div.getAttribute("data-price")), // Unit price of item
                price: parseFloat(div.getAttribute("data-price")) * quantity, // Total price for this item
                temp: div.getAttribute("data-type") === "drink"
                    ? div.querySelector("select").value // If it's a drink, get hot/cold value
                    : null // Not a drink, no temperature selection
            });
        }
    });

    // If no items were selected, show alert and stop function
    if (items.length === 0) {
        alert("Please select at least one item");
        return;
    }

    // === Display receipt to user ===
    let receiptHTML = "<ul style='list-style:none; padding-left:0'>"; // Start receipt list
    let total = 0; // Initialize total amount

    // Loop through each item to build receipt HTML and calculate total
    items.forEach((item) => {
        let line = `${item.name}`; // Start with item name

        if (item.temp) line += ` (${item.temp})`; // Add Hot/Cold if drink

        line += ` x${item.quantity} - RM${item.price.toFixed(2)}`; // Add quantity and price
        total += item.price; // Add to total

        // Append line to receipt
        receiptHTML += `<li style="padding:5px 0;">${line}</li>`;
    });

    receiptHTML += "</ul>"; // End receipt list

    // Insert receipt into the order-list container in the DOM
    document.getElementById("order-list").innerHTML = receiptHTML;

    // Show total amount in the designated HTML element
    document.getElementById("total").textContent = total.toFixed(2);
    document.getElementById("total-container").style.display = "block";

    // === Send order data to backend via fetch API ===
    fetch("php/submit.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" }, // Indicate JSON content
        body: JSON.stringify({ items, total }) // Convert items and total to JSON
    })
    .then(async response => {
        const data = await response.json(); // Parse JSON response
        if (!response.ok) throw new Error(data.message || "Server error"); // If error, throw it
        return data; // Otherwise, return data to next .then
    })
    .then(data => {
        // Success message after order is saved
        alert(`Order #${data.order_id} saved!\n${data.message}`);

        // Reset all quantity inputs to 0
        document.querySelectorAll("input[type='number']").forEach(i => i.value = 0);
    })
    .catch(err => {
        // Handle any error during fetch or backend failure
        console.error("Order Error:", err);
        alert(`Error: ${err.message}`);
    });
}
