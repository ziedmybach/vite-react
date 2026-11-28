import sys,io,os;sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
from wp import *
from PIL import Image
def set_image(s,pid,path,slug,trim=False):
    im=Image.open(path)
    if im.mode in('RGBA','LA','P'):
        im=im.convert('RGBA'); bg=Image.new('RGB',im.size,'white'); bg.paste(im,mask=im.split()[3]); im=bg
    im=im.convert('RGB'); side=max(im.size); c=Image.new('RGB',(side,side),'white'); c.paste(im,((side-im.size[0])//2,(side-im.size[1])//2))
    c=c.resize((800,800),Image.LANCZOS); b=io.BytesIO(); c.save(b,'WEBP',quality=85)
    p=api(s,'GET',f'wc/v3/products/{pid}')
    m=req(s,'POST',BASE+'/wp-json/wp/v2/media',files={'file':(slug+'.webp',b.getvalue(),'image/webp')}).json()
    api(s,'POST',f"wp/v2/media/{m['id']}",json={'alt_text':p['name']+' - Full Market Cannes','title':p['name']})
    r=api(s,'POST',f'wc/v3/products/{pid}',json={'images':[{'id':m['id']}]})
    print(pid,r['name'],r['images'][0]['src'])
if __name__=='__main__':
    s=session()
    for pid,path,slug in [(7619,'web/napolitain.jpg','lu-napolitain-chocolat-x6'),(7623,'web/coquillettes.jpg','panzani-coquillettes-500g'),(7605,'web/sirop.jpg','sirop-fraise-belle-france')]:
        set_image(s,pid,path,slug)
