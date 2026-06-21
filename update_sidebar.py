import os
import re

php_files = [f for f in os.listdir('.') if f.endswith('.php')]

for file in php_files:
    if file == 'login.php' or file == 'logout.php':
        continue
        
    with open(file, 'r', encoding='utf-8') as f:
        content = f.read()
    
    if '<div class="sidebar">' in content:
        # We need to find the extent of the sidebar div
        start = content.find('<div class="sidebar">')
        
        # Simple counting of divs
        div_count = 0
        i = start
        end = -1
        while i < len(content):
            if content[i:i+4] == '<div':
                div_count += 1
            elif content[i:i+6] == '</div>':
                div_count -= 1
                if div_count == 0:
                    end = i + 6
                    break
            i += 1
            
        if end != -1:
            new_content = content[:start] + "<?php include 'includes/sidebar.php'; ?>" + content[end:]
            with open(file, 'w', encoding='utf-8') as f:
                f.write(new_content)
            print(f"Updated {file}")
