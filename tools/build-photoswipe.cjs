// Pass the extracted directory of https://registry.npmjs.org/photoswipe/-/photoswipe-5.4.4.tgz
const fs=require('node:fs'),path=require('node:path');
const root=path.resolve(__dirname,'..'),dist=path.resolve(process.argv[2],'dist');
const read=f=>fs.readFileSync(f,'utf8').replace(/\r\n/g,'\n');
const write=(f,s)=>fs.writeFileSync(path.join(root,f),s);
if(JSON.parse(read(path.join(dist,'../package.json'))).version!=='5.4.4')throw Error('Expected PhotoSwipe 5.4.4');
const version=read(path.join(root,'smartbeaver.php')).match(/\* Version: (\d+\.\d+\.\d+)/)[1];
write('PhotoSwipe-LICENSE.txt',read(path.join(dist,'../LICENSE')));
const esm=read(path.join(dist,'photoswipe.esm.js'));
if(!esm.includes('export { PhotoSwipe as default };'))throw Error('Unexpected module format');
write('folder-photoswipe.'+version+'.js','/*! PhotoSwipe 5.4.4 | MIT | See PhotoSwipe-LICENSE.txt and credits.txt */\n(function () {\n"use strict";\n'+esm.replace(/export \{ PhotoSwipe as default \};[\s\S]*$/,'window.smartbeaverFolderViewer = { PhotoSwipe };\n})();\n'));
write('folder-lightbox.'+version+'.css',read(path.join(dist,'photoswipe.css')).replace(/^(?=(?:div)?\.pswp__)/gm,'.sb-swipe ').replace(/^\.(pswp(?!__))/gm,'.sb-swipe.$1').replaceAll('pswp-clockwise','smartbeaver-clockwise')+read(path.join(__dirname,'folder-controls.css')));

