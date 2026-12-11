<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Csrf;
use App\Models\Dashboard;
use App\Services\Admin\AdminDataTableService;
use App\Services\Auth\AuthorizationService;
use App\Services\Pricing\PriceRefresh;
use App\Services\Review\BulkReview;
use App\Services\Review\ReviewCursor;
use App\Services\Review\ReviewDecisionService;
use App\Services\Review\ReviewQueueQuery;
use App\Services\Review\ReviewCalibrationService;

/** LS-89 BE-4: price observations, the review queue, review decisions and unresolved listings. */
final class AdminReviewController extends AdminBaseController {
    public function observations(): void { if(!$this->requirePermission('review.view')) return; $d=new Dashboard();$this->render('observations','Price Observations',['can_decide'=>$this->can('review.decide'),'categories'=>$d->rows("SELECT slug,name FROM product_categories ORDER BY sort_order,name"),'observations'=>$d->observations($_GET['status']??null,trim((string)($_GET['q']??''))),'products'=>$d->reviewProductOptions(),'sources'=>$d->reviewSourceOptions(),'batch_options'=>$d->reviewBatchOptions(),'status'=>$_GET['status']??'','q'=>trim((string)($_GET['q']??''))]); }
    public function review(): void {
        if(!$this->requirePermission('review.view')) return;
        $d=new Dashboard();
        $filters=$this->reviewFilters();
        $this->render('review','Observation Review',[
            'queue'=>$d->reviewQueue($filters),
            'summary'=>$d->reviewQueueSummary(),
            'products'=>$d->reviewProductOptions(),
            'sources'=>$d->reviewSourceOptions(),
            'batch_options'=>$d->reviewBatchOptions(),
            'import_runs'=>$d->importRunOptions(),
            'filters'=>$filters,
            'can_decide'=>$this->can('review.decide'),
        ]);
    }
    /** LS-96 B: a read-only per-model summary of the queue with an "if approved" price preview. Writes nothing. */
    public function reviewByModel(): void {
        if(!$this->requirePermission('review.view')) return;
        $dataset=strtoupper(trim((string)($_GET['dataset'] ?? 'REAL')));
        if(!in_array($dataset,['REAL','MOCK_TEST','UNKNOWN'],true)) $dataset='REAL';
        // LS-102 A: the same read-only per-model summary, re-ordered by leverage with a headline of the waiting value
        $worklist=(new \App\Services\Review\ReviewWorklist())->build($dataset);
        $this->render('review-by-model','Review by model',[
            'rows'=>$worklist['rows'],
            'headline'=>$worklist['headline'],
            'dataset'=>$dataset,
            'min_sample'=>\App\Services\Review\ReviewModelSummary::MIN_SAMPLE,
        ]);
    }
    /** LS-103 1/2: read-only sweep of rows that feed a public price but whose title does not name the matched model
     * (the C8/C10 case). Lists them grouped by model with the withdraw impact. Writes nothing; a person decides each. */
    public function priceIntegrity(): void {
        if(!$this->requirePermission('review.view')) return;
        $report=(new \App\Services\Review\PriceIntegrity())->report();
        $this->render('price-integrity','Price integrity',[
            'products'=>$report['products'],
            'summary'=>$report['summary'],
            'min_sample'=>\App\Services\Review\PriceIntegrity::MIN_SAMPLE,
            'can_decide'=>$this->can('review.decide'),
        ]);
    }
    /** LS-103 3: step 1 of a one-click withdraw of the flagged rows that feed a public price. Shows the chosen rows and
     * the combined price impact before anything is written. Writes nothing. */
    public function priceIntegrityWithdraw(): void {
        if(!$this->requirePermission('review.decide')) return;
        if (!Csrf::verify($_POST['_token']??null)) { http_response_code(419); $this->view('errors/419',['title'=>'แบบฟอร์มหมดอายุ']); return; }
        $posted=$_POST['ids']??[];
        $ids=BulkReview::ids($posted);
        // BulkReview::ids caps at MAX_ROWS; count the distinct positive ids the owner actually ticked so the confirm page
        // can warn when the selection was truncated, rather than silently handling only the first MAX_ROWS of them.
        $distinct=count(array_unique(array_filter(array_map('intval',is_array($posted)?$posted:explode(',',(string)$posted)),static fn(int $i):bool=>$i>0)));
        $preview=(new \App\Services\Review\PriceIntegrity())->previewWithdraw($ids);
        if($preview['eligible_ids']===[]){ $this->flash('danger',t('price.integrity.withdraw.none')); $this->redirect('/admin/price-integrity'); }
        $this->render('price-integrity-withdraw','Price integrity',[
            'products'=>$preview['products'],
            'eligible_ids'=>$preview['eligible_ids'],
            'ineligible_ids'=>$preview['ineligible_ids'],
            'truncated'=>max(0,$distinct-count($ids)),
            'cap'=>BulkReview::MAX_ROWS,
            'min_sample'=>\App\Services\Review\PriceIntegrity::MIN_SAMPLE,
        ]);
    }
    /** step 2: withdraw the confirmed rows one by one (each through ReviewDecisionService::withdraw, audited), then
     * recalculate the affected models. Only rows the sweep flags are touched; a person confirms + supplies reason/destination. */
    public function priceIntegrityWithdrawApply(): void {
        if(!$this->requirePermission('review.decide')) return;
        if (!Csrf::verify($_POST['_token']??null)) { http_response_code(419); $this->view('errors/419',['title'=>'แบบฟอร์มหมดอายุ']); return; }
        $ids=BulkReview::ids($_POST['ids']??[]);
        $to=(string)($_POST['to']??'');
        $reason=trim((string)($_POST['reason']??''));
        if($ids===[] || ($_POST['confirm']??'')!=='1' || !in_array($to,ReviewDecisionService::WITHDRAW_TO,true) || $reason===''){
            $this->flash('danger',t('price.integrity.withdraw.badrequest')); $this->redirect('/admin/price-integrity');
        }
        $result=(new \App\Services\Review\BulkWithdraw())->apply($ids,$to,$reason,(int)$this->user()['id']);
        $price=$this->priceResultMessage((new PriceRefresh())->refresh($result['product_ids']));
        $msg=t('price.integrity.withdraw.done',['done'=>$result['done'],'failed'=>count($result['failed']),'skipped'=>count($result['ineligible'])]);
        $this->flash($result['done']>0?$price['type']:'warning',$msg.($price['text']===''?'':' · '.$price['text']));
        $this->redirect('/admin/price-integrity');
    }
    /** LS-90 T8: step 1 of a bulk decision, showing the chosen rows and their warnings. Writes nothing. */
    public function reviewBulk(): void {
        if(!$this->requirePermission('review.decide')) return;
        if (!Csrf::verify($_POST['_token']??null)) { http_response_code(419); $this->view('errors/419',['title'=>'แบบฟอร์มหมดอายุ']); return; }
        $decision=(string)($_POST['decision']??'');
        $ids=BulkReview::ids($_POST['ids']??'');
        $bulk=new BulkReview();
        $rows=in_array($decision,ReviewDecisionService::DECISIONS,true) ? $bulk->preview($ids) : [];
        $back=$this->safeReviewReturnPath((string)($_POST['return_to']??''),'/admin/review-queue');
        if($rows===[]){ $this->flash('danger',t('review.bulk.none')); $this->redirect($back); }
        // LS-102 B: only an approval changes a price, so the read-only impact preview is shown only then
        $impact=$decision==='approved' ? $bulk->impact($ids) : [];
        $this->render('review-bulk','Bulk review',['rows'=>$rows,'decision'=>$decision,'back_path'=>$back,'impact'=>$impact,'min_sample'=>\App\Services\Pricing\PublicSnapshot::MIN_SAMPLE]);
    }
    /** step 2: saves the ticked rows one by one, then recalculates the models whose price inputs changed */
    public function reviewBulkApply(): void {
        if(!$this->requirePermission('review.decide')) return;
        if (!Csrf::verify($_POST['_token']??null)) { http_response_code(419); $this->view('errors/419',['title'=>'แบบฟอร์มหมดอายุ']); return; }
        $decision=(string)($_POST['decision']??'');
        $ids=BulkReview::ids($_POST['ids']??[]);
        $back=$this->safeReviewReturnPath((string)($_POST['return_to']??''),'/admin/review-queue');
        if(!in_array($decision,ReviewDecisionService::DECISIONS,true) || $ids===[] || ($_POST['confirm']??'')!=='1'){ $this->flash('danger',t('review.bulk.none')); $this->redirect($back); }
        $result=(new BulkReview())->apply($ids,$decision,(int)$this->user()['id'],trim((string)($_POST['note']??'')));
        $text=t('review.bulk.done',['done'=>$result['done'],'failed'=>count($result['failed'])]);
        foreach(array_slice($result['failed'],0,5,true) as $id=>$code) $text.=' · #'.$id.' '.t('review.err.'.$code,['codes'=>'']);
        $type=$result['failed']===[] ? 'success' : 'danger';
        // as with a single decision, only an approval changes what a price is calculated from
        if($decision==='approved' && $result['product_ids']!==[]){
            $price=$this->priceResultMessage((new PriceRefresh())->refresh($result['product_ids']));
            if($price['text']!=='') $text.=' · '.$price['text'];
            if($price['type']==='danger') $type='danger';
        }
        $this->flash($type,$text);
        $this->redirect($back);
    }
    /** LS-90 T2: every pending real listing with what approving it would do, as a CSV for checking outside the browser. Admin only. */
    public function reviewExport(): void {
        if(!$this->requirePermission('review.view')) return;
        $csv=(new \App\Services\Review\ReviewExport())->pendingCsv();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="pending-review-'.date('Ymd').'.csv"');
        header('Cache-Control: no-store');
        $this->audit('review_queue_exported','price_observation',null,[]);
        echo $csv;
    }
    public function reviewDetail(string $id): void {
        if(!$this->requirePermission('review.view')) return;
        $observationId=filter_var($id,FILTER_VALIDATE_INT);
        if(!$observationId){
            http_response_code(404);
            $this->render('placeholder','Review record not found',['description'=>'Observation ID is invalid.']);
            return;
        }
        $d=new Dashboard();
        $observation=$d->reviewObservationDetail((int)$observationId);
        if(!$observation){
            http_response_code(404);
            $this->render('placeholder','Review record not found',['description'=>'Observation not found.']);
            return;
        }
        $backPath=$this->safeReviewReturnPath((string)($_GET['return_to'] ?? ''),'/admin/review-queue');
        $this->render('review-detail','Review Observation #'.(int)$observation['id'],[
            'observation'=>$observation,
            'products'=>$d->reviewProductOptions(),
            'back_path'=>$backPath,
            'cursor'=>$this->queueFiltersOf($backPath)===null ? null : ReviewCursor::around((new ReviewQueueQuery())->reviewQueueIds($this->queueFiltersOf($backPath)),(int)$observationId),
            'ram_facts'=>(new \App\Services\Review\RamReviewFacts(\App\Core\Database::connection($GLOBALS['config']['db'])))->forObservation((int)$observation['id']),
            // LS-102 C: for an approved row, what withdrawing it would do to the model price (read-only; the C8/C10 case)
            'withdraw_impact'=>(string)$observation['verified_status']==='approved' ? (new \App\Services\Review\WithdrawImpact())->forObservation((int)$observation['id']) : null,
            'min_sample'=>\App\Services\Pricing\PublicSnapshot::MIN_SAMPLE,
        ]);
    }
    public function reviewAnalytics(): void { if(!$this->requirePermission('review.analytics.view')) return; $filters=['category'=>$_GET['category']??null,'source_id'=>$_GET['source_id']??null,'provider'=>$_GET['provider']??null,'from'=>$_GET['from']??null,'to'=>$_GET['to']??null,'lane'=>$_GET['lane']??null,'outcome'=>$_GET['outcome']??null]; $this->render('review-analytics','Review Analytics',['report'=>(new ReviewCalibrationService())->report($filters)]); }
    public function unresolved(): void {
        if(!$this->requirePermission('products.view')) return;
        // LS-20 C4: read the value once; the old form read $_GET['status'] again after testing its default, so a missing parameter gave '' and a PHP warning instead of 'open'
        $status=(string)($_GET['status'] ?? 'open'); if(!in_array($status,['open','stale','decided','all'],true)){ $status='open'; }
        $kind=$status==='open' && in_array($_GET['kind'] ?? '',\App\Services\Admin\UnresolvedListingQueue::KINDS,true) ? (string)$_GET['kind'] : null;
        $page=max(1,(int)($_GET['page']??1)); $per=$kind===null ? 25 : \App\Services\Admin\UnresolvedListingQueue::BULK_MAX;
        $svc=new \App\Services\Admin\UnresolvedListingQueue();
        $list=$svc->overview($per,($page-1)*$per,$status,$kind);
        $this->render('unresolved','Unresolved listings',['rows'=>$list['rows'],'total'=>$list['total'],'kinds'=>$list['kinds'],'kind'=>$kind,'status'=>$status,'page'=>$page,'per'=>$per,
            'actionsAvailable'=>$svc->actionsAvailable(),'canManage'=>(new AuthorizationService())->can($this->user(),'products.manage')]);
    }
    public function unresolvedAction(): void {
        if(!$this->requirePermission('products.manage')) return;
        if(!Csrf::verify($_POST['_token']??null)) { $this->flash('danger','Session expired. Please retry.'); $this->redirect('/admin/unresolved-listings'); }
        $svc=new \App\Services\Admin\UnresolvedListingQueue();
        $rawId=$this->postId('raw_id');
        $actor=(int)$this->user()['id'];
        $note=trim((string)($_POST['note'] ?? '')) ?: null;
        $messages=['MIGRATION_019_NOT_APPLIED'=>'The decision table is not installed yet (migration 019).','ALIAS_TOO_SHORT'=>'The alias is too short.','ALIAS_ONLY_DIGITS'=>'A number alone is not an alias.','ALIAS_HAS_NO_MODEL_NUMBER'=>'The alias must contain a model number.','ALIAS_SUFFIX_DIFFERS_FROM_PRODUCT'=>'The alias and the product must agree on Ti / Super / XT: a Super alias cannot point at a plain model, and a plain alias cannot point at a Ti.','LISTING_NOT_IN_QUEUE'=>'That listing is not in the queue.','PRODUCT_NOT_FOUND'=>'Choose a product.','ALIAS_DOES_NOT_RESOLVE_THIS_LISTING'=>'With this alias the listing would still not resolve to the chosen product.','ALREADY_DECIDED'=>'This listing already has a decision.','ALIAS_OR_DECISION_ALREADY_EXISTS'=>'That alias or decision already exists.'];
        // LS-94 Q: several rows that can never give a price at once, and putting a dismissed row back
        if(($_POST['action']??'')==='bulk_dismiss') {
            $kind=(string)($_POST['kind']??'');
            $r=$svc->dismissMany(is_array($_POST['ids']??null) ? array_filter($_POST['ids'],'is_scalar') : [],$kind,$actor);
            $this->flash($r['done']>0?'success':'danger',t('unres.bulk_done',['done'=>$r['done'],'skipped'=>$r['skipped']]));
            $this->redirect('/admin/unresolved-listings'.(in_array($kind,\App\Services\Admin\UnresolvedListingQueue::KINDS,true) ? '?status=open&kind='.$kind : ''));
        }
        if(!$rawId) { $this->flash('danger','Choose a listing.'); $this->redirect('/admin/unresolved-listings'); }
        if(($_POST['action']??'')==='restore') {
            $r=$svc->restore($rawId,$actor);
            $this->flash($r['ok']?'success':'danger',t($r['ok']?'unres.restored':'unres.restore_failed'));
            $this->redirect('/admin/unresolved-listings?status=decided');
        }
        if(($_POST['action']??'')==='dismiss') {
            $r=$svc->dismiss($rawId,$actor,$note);
            $this->flash($r['ok']?'success':'danger',$r['ok']?'Listing dismissed.':($messages[$r['error']]??'Could not dismiss.'));
        } elseif(($_POST['action']??'')==='alias') {
            $r=$svc->addAlias($rawId,(int)(filter_input(INPUT_POST,'product_id',FILTER_VALIDATE_INT) ?: 0),trim((string)($_POST['alias_text']??'')),$actor,$note);
            $err=(string)($r['error']??'');
            $this->flash($r['ok']?'success':'danger',$r['ok']?'Alias added. It applies to future imports; no price was changed.':(str_starts_with($err,'ALIAS_WOULD_CHANGE_OTHER_LISTINGS')?t('msg.alias_would_change',['n'=>substr($err,strrpos($err,':')+1)]):($messages[$err]??'Could not save the alias.')));
        } else { $this->flash('danger','Unknown action.'); }
        $this->redirect('/admin/unresolved-listings');
    }
    public function reviewCorrection(): void {
        if(!$this->requirePermission('review.correct')) return;
        if (!Csrf::verify($_POST['_token']??null)) { http_response_code(419); $this->view('errors/419',['title'=>'แบบฟอร์มหมดอายุ']); return; }
        $id=$this->postId('observation_id');
        $field=(string)($_POST['field_name']??'');
        $value=$_POST['corrected_value']??null;
        $reason=trim((string)($_POST['reason']??''));
        if($id){
            $r=(new Dashboard())->correctObservation((int)$id,$field,$value,$reason,(int)$this->user()['id']);
            if(($r['ok'] ?? false)===true) $this->flash('success',t('review.done.corrected'));
            else $this->flash('danger',t('review.err.'.($r['errors'][0] ?? 'UNSUPPORTED_FIELD')));
        }
        $this->redirect($this->safeReviewReturnPath((string)($_POST['return_to'] ?? ''),$id ? '/admin/review/'.(int)$id : '/admin/review-queue'));
    }
    public function reviewDecision(): void {
        if(!$this->requirePermission('review.decide')) return;
        if (!Csrf::verify($_POST['_token']??null)) { http_response_code(419); $this->view('errors/419',['title'=>'แบบฟอร์มหมดอายุ']); return; }
        $id=$this->postId('observation_id');
        $decision=(string)($_POST['decision']??'');
        // LS-93 B2: a decision made while stepping through a queue opens the next row of that queue
        $queuePath=$this->safeReviewReturnPath((string)($_POST['queue_path']??''),'');
        $filters=$queuePath==='' ? null : $this->queueFiltersOf($queuePath);
        if($id){
            $query=new ReviewQueueQuery();
            $before=$filters===null ? [] : $query->reviewQueueIds($filters);
            $result=(new ReviewDecisionService())->decide((int)$id,$decision,trim((string)($_POST['notes']??'')),(int)$this->user()['id']);
            // only an approval changes what a price is calculated from; rejecting a pending row leaves every price as it was
            $this->reviewOutcome($result,'review.done.'.$decision,$decision==='approved');
            if($filters!==null && $result['ok']){
                $next=ReviewCursor::afterDecision($before,(int)$id,$query->reviewQueueIds($filters));
                if($next!==null) $this->redirect('/admin/review/'.$next.'?return_to='.rawurlencode($queuePath));
                $_SESSION['flash']['message']=($_SESSION['flash']['message']??'').' · '.t('review.nav.done');
                $this->redirect($queuePath);
            }
        }
        $this->redirect($this->safeReviewReturnPath((string)($_POST['return_to'] ?? ''),$id ? '/admin/review/'.(int)$id : '/admin/review-queue'));
    }
    /** LS-89 BE-2: take an approved listing out of the price data, with a reason, and bring that model's price up to date */
    public function reviewWithdraw(): void {
        if(!$this->requirePermission('review.decide')) return;
        if (!Csrf::verify($_POST['_token']??null)) { http_response_code(419); $this->view('errors/419',['title'=>'แบบฟอร์มหมดอายุ']); return; }
        $id=$this->postId('observation_id');
        $to=(string)($_POST['to']??'');
        if($id){
            $result=(new ReviewDecisionService())->withdraw((int)$id,$to,(string)($_POST['reason']??''),(int)$this->user()['id']);
            $this->reviewOutcome($result,$to==='pending'?'review.done.reopened':'review.done.withdrawn',true);
        }
        $this->redirect($this->safeReviewReturnPath((string)($_POST['return_to'] ?? ''),$id ? '/admin/review/'.(int)$id : '/admin/review-queue'));
    }
    /** says what a decision did; when it changed the price data, recalculates the models concerned and says what happened to their price */
    /** a positive id posted with a form, or 0 */
    private function postId(string $key): int { $v=$_POST[$key] ?? null; return is_scalar($v) ? max(0,(int)filter_var($v,FILTER_VALIDATE_INT)) : 0; }
    private function reviewOutcome(array $result,string $doneKey,bool $refreshPrices): void {
        if(!$result['ok']){
            $this->flash('danger',t('review.err.'.$result['error'],['codes'=>implode(', ',$result['errors'])]));
            return;
        }
        if(!$refreshPrices){ $this->flash('success',t($doneKey)); return; }
        $price=$this->priceResultMessage((new PriceRefresh())->refresh($result['product_ids']));
        $this->flash($price['type'],t($doneKey).($price['text']==='' ? '' : ' · '.$price['text']));
    }
    public function observationsData(): void { if(!$this->requirePermission('review.view')) return; $this->json((new AdminDataTableService())->observations($_GET,$this->baseUrl(),$this->can('review.decide'))); }
    public function reviewData(): void { if(!$this->requirePermission('review.view')) return; $this->json((new AdminDataTableService())->reviewQueue($_GET,$this->baseUrl(),$this->can('review.decide'))); }
    /** the filters of a review queue address, or null when the address is not the review queue */
    private function queueFiltersOf(string $path): ?array {
        if(!preg_match('#^/admin/review-queue(\?|$)#',$path)) return null;
        parse_str((string)parse_url($path,PHP_URL_QUERY),$query);
        return $this->reviewFilters(array_filter($query,'is_scalar'));
    }
    private function reviewFilters(?array $input=null): array {
        $input ??= array_filter($_GET,'is_scalar');
        $dataset=strtoupper(trim((string)($input['dataset'] ?? 'REAL')));
        if(!in_array($dataset,['REAL','MOCK_TEST','UNKNOWN','ALL'],true)) $dataset='REAL';
        $status=strtolower(trim((string)($input['status'] ?? 'pending')));
        if(!in_array($status,['pending','approved','rejected','excluded','all'],true)) $status='pending';
        $lane=strtolower(trim((string)($input['lane'] ?? '')));
        if(!in_array($lane,['','green','amber','red'],true)) $lane='';
        $provenance=strtoupper(trim((string)($input['provenance'] ?? '')));
        if(!in_array($provenance,['','LISTING_LEVEL','SEARCH_RESULT_LEVEL','GENERIC_SOURCE'],true)) $provenance='';
        $runId=trim((string)($input['run_id'] ?? ''));
        $runId=preg_replace('/[^A-Za-z0-9_.:-]/','',$runId) ?? '';
        if(strlen($runId)>120) $runId=substr($runId,0,120);
        $sort=strtolower(trim((string)($input['sort'] ?? 'attention')));
        if(!in_array($sort,['attention','newest','oldest','price_asc','price_desc'],true)) $sort='attention';
        $productId=filter_var($input['product_id'] ?? null,FILTER_VALIDATE_INT) ?: null;
        $sourceId=filter_var($input['source_id'] ?? null,FILTER_VALIDATE_INT) ?: null;
        $page=filter_var($input['page'] ?? null,FILTER_VALIDATE_INT) ?: 1;
        $impact=in_array($input['impact'] ?? '',['price','first_price'],true) ? (string)$input['impact'] : '';
        $signal=in_array($input['signal'] ?? '',['clean','old','duplicate','mismatch','multi_model','whole_pc'],true) ? (string)$input['signal'] : '';
        $importRun=preg_replace('/[^A-Za-z0-9_.:-]/','',(string)($input['import_run'] ?? '')) ?? '';
        return [
            'impact'=>$impact,
            'signal'=>$signal,
            'import_run'=>substr($importRun,0,80),
            'dataset'=>$dataset,
            'status'=>$status,
            'lane'=>$lane,
            'provenance'=>$provenance,
            'run_id'=>$runId,
            'sort'=>$sort,
            'product_id'=>$productId,
            'source_id'=>$sourceId,
            'q'=>trim((string)($input['q'] ?? '')),
            'page'=>max(1,$page),
            'per_page'=>25,
        ];
    }
    private function safeReviewReturnPath(string $path,string $fallback): string {
        $path=trim($path);
        if($path==='' || $path[0] !== '/' || str_starts_with($path,'//')) return $fallback;
        if(preg_match('#^/admin/(review-queue|price-observations)(\?[^\r\n]*)?$#',$path) || preg_match('#^/admin/review/[0-9]+(\?.*)?$#',$path)) return $path;
        return $fallback;
    }
}
