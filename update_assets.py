import os

php_files = [f for f in os.listdir('.') if f.endswith('.php')]

for file in php_files:
    with open(file, 'r', encoding='utf-8') as f:
        content = f.read()
    
    # Replace the script tag
    old_script = '<script src="assets/js/script.js"></script>'
    new_script = '<script src="assets/js/script.js?v=<?= time(); ?>"></script>'
    if old_script in content:
        content = content.replace(old_script, new_script)
        with open(file, 'w', encoding='utf-8') as f:
            f.write(content)
        print(f"Updated script tag in {file}")
        
    old_css = '<link rel="stylesheet" href="assets/css/style.css">'
    new_css = '<link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">'
    if old_css in content:
        content = content.replace(old_css, new_css)
        with open(file, 'w', encoding='utf-8') as f:
            f.write(content)
        print(f"Updated css link in {file}")
