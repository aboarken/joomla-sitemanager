<?php
// renders the override with small stand-ins for Joomla, using the real story data
namespace Joomla\CMS { class Factory{static function getApplication(){return $GLOBALS['app'];}} }
namespace Joomla\CMS\HTML { class HTMLHelper{static function addIncludePath($p){} static function _($k,...$a){ if($k=='date')return (new \DateTime($a[0]))->format($a[1]); if($k=='cleanImageURL'){return (object)['url'=>explode('#',$a[0])[0],'attributes'=>['width'=>950,'height'=>595]];} return '';}} }
namespace Joomla\CMS\Language { class Text{static function _($s){return $s;}} }
namespace Joomla\CMS\Router { class Route{static function _($u){return htmlspecialchars($u);}} }
namespace Joomla\CMS\Layout { class FileLayout{} }
namespace Joomla\Component\Content\Site\Helper { class RouteHelper{static function getArticleRoute($s,$c,$l){return "/multimedia/".(getenv("PG")?:"news")."/$s";}} }
namespace {
error_reporting(E_ALL);set_error_handler(function($n,$m,$f,$l){fwrite(STDERR,"PHP: $m $f:$l\n");});
define('_JEXEC',1);define('JPATH_ROOT','/x');$N=(int)($argv[1]??2);define('JPATH_COMPONENT','/x');
class P{function __construct(public $d=[]){}function get($k,$x=null){return $this->d[$k]??$x;}function def($k,$x){return $this->d[$k]??$x;}}
class M{function getActive(){return (object)['id'=>315];}function getItems($a,$v,$f){$t=['multimedia/news'=>[315,'News'],'multimedia/blog'=>[2,'Blog'],'multimedia/events'=>[3,'Events'],'multimedia/achievements'=>[4,'Achievements']];return (object)['id'=>$t[$v][0],'title'=>$t[$v][1]];}}
class WA{function registerAndUseStyle(...$a){fwrite(STDERR,"css: $a[1]\n");}} class D{function getWebAssetManager(){return new WA;}}
class A{function getMenu(){return new M;}function getDocument(){return new D;}function get($k){return 'Thamer International Schools';}}
$app=new A;
class V{public $pageclass_sfx='',$lead_items=[],$intro_items=[],$link_items=[],$params,$category,$pagination;function render(){include __DIR__.'/../build/blog.php';}}
$v=new V;$v->params=new P;$v->category=(object)['id'=>(int)(getenv('CAT')?:96),'title'=>ucfirst(getenv('PG')?:'news')];
$v->pagination=new class{public $pagesTotal=3;public $limitstart=0;function getPagesLinks(){return file_get_contents(__DIR__.'/pag.html');}};
$it=array_map(fn($x)=>(object)['slug'=>$x['slug'],'catid'=>96,'language'=>'*','title'=>$x['title'],'params'=>new P(['access-view'=>true]),'images'=>json_encode(['image_intro'=>$x['img'],'image_intro_alt'=>$x['alt']]),'publish_up'=>$x['date'],'created'=>$x['date'],'state'=>1,'introtext'=>$x['intro'],'event'=>new stdClass],json_decode(file_get_contents(getenv('ALL')?__DIR__.'/../ba/all.'.getenv('ALL').'.json':(getenv('PG')&&getenv('PG')!='news'?__DIR__.'/../ba/'.getenv('PG').'.json':__DIR__.'/items.json')),true));
$v->lead_items=array_slice($it,0,$N);$v->intro_items=array_slice($it,$N,(int)($argv[2]??6));$v->link_items=array_slice($it,$N+6,(int)($argv[3]??4));$v->pagination->limitstart=(int)($argv[4]??0);$v->render();}
