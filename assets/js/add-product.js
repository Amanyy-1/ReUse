const input = document.getElementById("photo-input");
const boxes = document.querySelectorAll(".photo-box");
const labels = ["Main", "Photo 2", "Photo 3"];
const publishButton = document.getElementById("publishButton");

publishButton.addEventListener("click",(event)=>{
    const publishLink = document.getElementById("publishLink");
    publishLink.href = "../index.html";
    // event.preventDefault();

})

document.getElementById("photo-add").addEventListener("click", () => input.click());

input.addEventListener("change", () => {
  boxes.forEach((box, i) => {
    const file = input.files[i];
    if (file) {
      box.innerHTML = "";
      const img = document.createElement("img");
      img.src = URL.createObjectURL(file);
      img.style.cssText = "width:100%;height:100%;object-fit:cover;";
      box.appendChild(img);
    } else {
      box.textContent = labels[i];
    }
  });
});
