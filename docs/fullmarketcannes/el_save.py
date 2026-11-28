import sys,os,json,re,random,string;sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
from wp import *
def rid(): return ''.join(random.choice('0123456789abcdef') for _ in range(7))
def load(s,pid):
    t=s.get(BASE+f'/wp-admin/post.php?post={pid}&action=elementor',timeout=180).text
    i=t.find('ElementorConfig'); j=t.find('{',i); cfg,_=json.JSONDecoder().raw_decode(t[j:])
    i=t.find('elementorCommonConfig'); j=t.find('{',i); cc,_=json.JSONDecoder().raw_decode(t[j:])
    return cfg['initial_document'], cc['ajax']['nonce']
def save(s,pid,elements,nonce):
    actions={"save_builder":{"action":"save_builder","data":{"status":"publish","elements":elements}}}
    r=s.post(BASE+'/wp-admin/admin-ajax.php',data={'action':'elementor_ajax','_nonce':nonce,'editor_post_id':str(pid),'initial_document_id':str(pid),'actions':json.dumps(actions)},timeout=180)
    return r.status_code, r.text[:200]
