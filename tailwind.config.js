/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.vue",
        "./node_modules/flowbite/**/*.js"
      ],
      theme: {
        extend: {
            zIndex: {
                '100': '100',
                '200': '200', 
              }
        },
      },
      plugins: [
          require('flowbite/plugin')
      ],
}

