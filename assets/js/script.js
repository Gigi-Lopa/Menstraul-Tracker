// Common JavaScript functions for CycleSync

// Import Bootstrap
const bootstrap = window.bootstrap

// Initialize tooltips
document.addEventListener("DOMContentLoaded", () => {
  var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
  var tooltipList = tooltipTriggerList.map((tooltipTriggerEl) => new bootstrap.Tooltip(tooltipTriggerEl))

  // Set current date as default for date inputs
  const dateInputs = document.querySelectorAll('input[type="date"]')
  const today = new Date().toISOString().split("T")[0]

  dateInputs.forEach((input) => {
    if (!input.value && input.id === "start_date") {
      input.value = today
    }
  })

  // Handle mobile navigation
  const navbarToggler = document.querySelector(".navbar-toggler")
  const navbarCollapse = document.querySelector(".navbar-collapse")

  if (navbarToggler && navbarCollapse) {
    document.addEventListener("click", (event) => {
      const isClickInside = navbarToggler.contains(event.target) || navbarCollapse.contains(event.target)

      if (!isClickInside && navbarCollapse.classList.contains("show")) {
        navbarToggler.click()
      }
    })
  }
})

// Function to format dates
function formatDate(dateString) {
  const options = { weekday: "long", year: "numeric", month: "long", day: "numeric" }
  return new Date(dateString).toLocaleDateString(undefined, options)
}

// Function to calculate days between two dates
function daysBetween(date1, date2) {
  const oneDay = 24 * 60 * 60 * 1000 // hours*minutes*seconds*milliseconds
  const firstDate = new Date(date1)
  const secondDate = new Date(date2)

  return Math.round(Math.abs((firstDate - secondDate) / oneDay))
}

// Function to show confirmation dialog
function confirmAction(message, callback) {
  if (confirm(message)) {
    callback()
  }
}
