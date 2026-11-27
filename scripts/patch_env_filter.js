const fs = require('fs');
const path = require('path');
const filePath = path.join(__dirname, '..', 'public', 'js', 'gulayguide-info.js');
let data = fs.readFileSync(filePath, 'utf8');
const oldA = '      ${buildPlantDropdown()}\\n      </div>\\n    </div>\\n    <div class="count-label">Showing ${list.length} plants</div>\\n';
const newA = '      ${buildPlantDropdown()}\\n      </div>\\n    </div>\\n    <div class="environment-filter">\\n      ${environmentFilters().map(env=>`<button class="env-filter-btn${activeEnvironmentFilter===env?\' active\' :\'\'}" onclick="setEnvironmentFilter(\'${env}\')">${env}</button>`).join(\'\')}\\n    </div>\\n    <div class="count-label">Showing ${list.length} plants</div>\\n';
if (!data.includes(oldA)) {
  console.error('OLD A pattern not found');
  process.exit(1);
}
data = data.replace(oldA, newA);
const oldB = '<div class="meta-row"><span>🏡</span><span>${p.environment}</span></div>';
const newB = '<div class="meta-row env-label ${envClass(p.environment)}"><span>🏡</span><span>${p.environment}</span></div>';
if (!data.includes(oldB)) {
  console.error('OLD B pattern not found');
  process.exit(1);
}
data = data.replace(oldB, newB);
fs.writeFileSync(filePath, data, 'utf8');
console.log('patched');
