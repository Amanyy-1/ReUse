let buttons = document.querySelectorAll(".categories button");
let cards = document.querySelectorAll(".card");

buttons.forEach(function(button) {

    button.addEventListener("click", function() {

        let category = button.getAttribute("data-category");

        buttons.forEach(function(btn) {
            btn.classList.remove("selected");
        });

        button.classList.add("selected");

        cards.forEach(function(card) {

            let productCategory = card.getAttribute("data-category");

            if (category == "all" || category == productCategory) {
                card.style.display = "block";
            }
            else {
                card.style.display = "none";
            }

        });

    });

});
