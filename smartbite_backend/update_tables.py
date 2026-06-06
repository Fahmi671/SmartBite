import os
import re

files_to_update = [
    "resources/views/menu/listmenuitem.blade.php.bak",
    "resources/views/staff/listofstaffaccount.blade.php.bak",
    "resources/views/prediction/demandprediction.blade.php.bak",
    "resources/views/home/managerhomepage.blade.php.bak"
]

for file_path in files_to_update:
    if not os.path.exists(file_path):
        continue
        
    with open(file_path, "r", encoding="utf-8") as f:
        content = f.read()
        
    # Replace the table opening tag with the wrapper and styled table/thead
    # Match <table class="..."> or <table class="..." style="...">
    content = re.sub(
        r'<table class="([^"]+)"(.*?)>\s*<thead>',
        r'<div style="border: 1px solid var(--border-light); border-radius: 8px; overflow: hidden;">\n                    <table class="\1"\2 style="margin-top: 0;">\n                        <thead style="background-color: #f8fafc;">',
        content
    )
    
    # Replace closing table tag to include closing div
    content = content.replace("</table>", "</table>\n                </div>")
    
    # Apply row hover effect to all <tr> inside <tbody>
    # We find <tbody> and apply to all <tr> inside it until </tbody>
    
    def process_tbody(match):
        tbody_content = match.group(1)
        # replace <tr> with styled <tr>
        styled_tr = '<tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor=\'#f8fafc\'" onmouseout="this.style.backgroundColor=\'transparent\'">'
        tbody_content = tbody_content.replace('<tr>', styled_tr)
        # Keep any existing style or onclick by using regex if needed, but in these files they are just <tr> mostly.
        # Wait, prediction table has some <tr> without class. Let's do a regex replace for <tr> that don't have style
        tbody_content = re.sub(r'<tr(?!\s+style)>', styled_tr, tbody_content)
        return "<tbody>" + tbody_content + "</tbody>"

    content = re.sub(r'<tbody>(.*?)</tbody>', process_tbody, content, flags=re.DOTALL)
    
    # For menu table, right align the Price column (3rd column)
    if "listmenuitem" in file_path:
        content = content.replace('<th>Price</th>', '<th style="text-align: right;">Price</th>')
        # Replace <td>RM7.00</td> with <td style="text-align: right; font-weight: 500;">RM7.00</td>
        content = re.sub(r'<td>(RM\d+\.\d+)</td>', r'<td style="text-align: right; font-weight: 500;">\1</td>', content)
        
    # For prediction table, right align Predicted Quantity and Recommended Purchase Amount
    if "demandprediction" in file_path:
        content = content.replace('<th>Predicted Quantity</th>', '<th style="text-align: right;">Predicted Quantity</th>')
        content = content.replace('<th>Recommended Purchase Amount</th>', '<th style="text-align: right;">Recommended Purchase Amount</th>')
        # Numbers like 25.0, 15.0, 40.0 in prediction
        content = re.sub(r'<td>(\d+\.\d+)</td>', r'<td style="text-align: right; font-weight: 500;">\1</td>', content)
        content = content.replace('<td class="highlight-text">', '<td class="highlight-text" style="text-align: right;">')
        content = content.replace('<td>None (Stock Sufficient)</td>', '<td style="text-align: right; color: var(--text-muted);">None (Stock Sufficient)</td>')
        
    # Write back to original file name
    out_file = file_path.replace(".bak", "")
    with open(out_file, "w", encoding="utf-8") as f:
        f.write(content)
        
print("Updated all tables successfully.")
