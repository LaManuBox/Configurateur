# Configurateur
sass --watch public/assets/style/scss/main.scss:public/assets/style/css/style.css

npx browser-sync start --proxy http://localhost:8000 --files "public/assets/style/css/*.css,templates/*.php" --port 3000 --no-notify --no-open