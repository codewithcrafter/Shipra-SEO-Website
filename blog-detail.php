<?php
require_once __DIR__ . '/includes/bootstrap.php';
$slug=trim($_GET['slug']??'');$siteBasePath=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??''))),'/');if($siteBasePath==='.')$siteBasePath='';$post=null;try{$q=db()->prepare("SELECT * FROM blogs WHERE slug=? AND status='published'");$q->execute([$slug]);$post=$q->fetch();}catch(Throwable $ignored){$post=null;}
if(!$post){
  $articles=require __DIR__.'/blog-articles.php';
  $articleExtensions=[
    'voice-search-local-seo'=>[
      'A useful way to improve this work is to listen for the words customers use before they make a booking. Reception staff may hear people ask whether a technician can come after work, whether a callout covers a particular suburb, or whether a repair can be completed in one visit. Those phrases often expose missing information on a page. Add the answer only after checking it with the team, then keep it current when hours or service policies change. This gives visitors a real answer instead of a page written around a guessed search phrase.',
      'Think about how a spoken answer differs from a list of search results. A person may be driving, carrying something or using a screen reader. The business name, service and next action should be easy to understand when read aloud. Keep phone numbers tappable, avoid hiding essential details in images, and make booking forms short enough to complete on a phone. Test the whole path yourself: search for the service, open the page, find availability and try to contact the business. Small usability problems can waste the visibility earned by good local information.',
      'For a small company, the work can be managed with a simple monthly check. Confirm profile hours, test the phone link, review new questions and look at calls or bookings from local pages. Note what changed and whether the quality of enquiries improved. Do not rebuild the site because one assistant gives a different answer on one day. Local results can vary by location and wording. Reliable information, useful pages and a good customer experience are the parts the business can control.'
    ],
    'multi-location-seo-cannibalization'=>[
      'A practical content checklist helps keep branch pages useful. Confirm that the address is staffed, opening hours are correct, listed services are available there and the contact route reaches the right team. Add local details that a visitor would use to make a decision, not filler about the city. If two branches have the same services but different appointment hours, explain that difference. If the locations really are identical, a well-structured locations page may be more helpful than separate pages that repeat each other.',
      'Internal links can also make the relationship between branches clearer. A locations page should introduce the choice and link to each real branch. A service page can identify which offices provide that service. Use a consistent URL pattern and avoid linking to the wrong branch from a page template. When staff move or a location closes, update navigation, profiles and contact details together. This prevents old pages from competing with current information and helps customers avoid travelling to an office that is no longer open.',
      'Review the pages with people who know the local operation. Ask a branch manager whether a detail is accurate and ask customer support which page they send to callers. A small test with real customers can reveal that a page needs a clearer map, a direct booking link or an explanation of parking. Search data points to possible overlap, but it cannot tell you whether the branch information is genuinely helpful. Combining analytics with local knowledge produces better decisions than judging pages only by their rankings.'
    ],
    'review-response-local-seo'=>[
      'A response should be written for the reviewer and for the next person reading the page. Keep it specific without repeating private details. If someone praises a careful installation, thank them for sharing the experience and recognise the team member if appropriate. If a complaint is about a missed appointment, acknowledge the inconvenience and invite a private conversation. Avoid arguing over exact timelines in public. A calm answer protects the dignity of the customer and gives future readers a better sense of how the business handles problems.',
      'Set a tone that fits the company rather than copying a response template from another brand. A family clinic may sound warm and reassuring; a specialist repair firm may be direct and practical. Templates can help staff remember the basics, but each published reply should respond to what the customer actually said. Before posting, check that the response contains no personal or health information, internal notes, or assumptions about the customer. If facts are uncertain, move the conversation offline and verify them first.',
      'It is useful to review response work alongside operations. If several customers mention slow updates, improve the update process and tell the team what has changed. If praise repeatedly names a particular service quality, make sure the website explains that service clearly and the business can deliver it consistently. Do not treat a quick reply as a fix for a broken process. The strongest local reputation comes from customers having a good experience, followed by a thoughtful response when they choose to share it.'
    ],
    'ai-overviews-local-search'=>[
      'A local page should answer the questions that matter before a customer contacts the business. Explain the service boundary, whether appointments are needed, what a first visit involves and what information helps staff give an accurate estimate. If pricing changes by materials or inspection, say that plainly. This gives people a useful basis for comparison and reduces calls that cannot become suitable work. Keep claims tied to what the team can provide, and include a review date where details are likely to change.',
      'Make important facts easy for both people and systems to confirm. The business profile, contact page and service page should not give conflicting phone numbers or opening times. Use clear names for locations and avoid vague labels such as “our main office” when a full address is needed. A clear page structure, descriptive headings and text that can be read without opening a PDF all make the information easier to use. Structured data should describe the same visible facts; adding extra claims only in code creates a mismatch.',
      'When a search summary changes, first check whether customers are still reaching the right information. Review actual calls and forms, not only screenshots of results. If a key service is misunderstood, improve the page and profile with a plain explanation. If a page is accurate and leads to relevant enquiries, a change in how it appears may not need an immediate redesign. Keep a record of updates and compare results over a sensible period. This helps separate a real business problem from normal variation in search presentation.'
    ],
    'link-building-ai-search-citations'=>[
      'Before pitching a source, make it easy to evaluate. Include the author, date, definitions, source data and limitations next to the finding. If an analysis covers only one region or a small group of customers, state that clearly. A journalist can then decide whether the result supports the point they want to make. A transparent limitation does not weaken a useful report; it prevents a reader from applying the finding too broadly. Original work is more likely to be cited accurately when its context is visible.',
      'A good outreach note is short and tailored. Mention the article or topic the recipient covers, explain one finding that may help their readers and link to the source. Do not imply that a publisher owes a link because you sent a pitch. If the finding is not useful to that audience, move on. Maintain a record of who was contacted and what feedback came back so future outreach can improve. Relationships built through relevant, respectful contact tend to be more durable than a one-off campaign chasing a placement target.',
      'Citation tracking is imperfect, so keep several measures in view. A referral visit can be attributed to a link, while brand awareness may show up later through a direct visit or a customer mentioning an article. Save examples of accurate third-party references and note whether they support the subject areas the business cares about. If a source gets a fact wrong, offer a correction with evidence. These practices improve the quality of public information and help the business understand whether its expertise is reaching people who can use it. Keep notes on meaningful corrections and mention context so the team can follow up consistently.'
    ],
    'toxic-backlinks-disavow'=>[
      'A sensible review begins with a timeline. Compare the date suspicious links appeared with site changes, agency work and known campaigns. Ask the previous provider for records if a link package was purchased. Note the anchor text, source type and destination page, but do not assume that every cluster represents a penalty. Search engines can ignore many poor links without any action from the site owner. A clear timeline helps distinguish an unwanted pattern from ordinary web noise and stops a team from reacting to an alarming dashboard label alone.',
      'If you decide action is justified, have a second person review the file before it is submitted. Check spelling, domain scope and whether any useful publication has been included by mistake. Keep the original export, the final file and a short decision note in a secure project folder. If the business later changes agencies, the next person can understand what was done and why. Avoid uploading a broad list copied from a vendor report without checking it. Precision matters because the tool can affect legitimate links as well as the ones you intended to ignore.',
      'After submission, continue checking the site as a whole. A decline in traffic may come from technical changes, outdated content, reduced demand or stronger competitors. Compare affected pages and queries and inspect crawl or indexation issues before assigning the cause to backlinks. If the site has a manual action, follow the official review process and be honest about past activity. Sustainable recovery means stopping harmful practices, fixing broader site issues and earning useful references over time, not repeatedly uploading new files in response to short-term ranking movement.'
    ],
    'unlinked-brand-mentions-seo'=>[
      'Start by deciding what counts as a meaningful mention. A trade article quoting a named specialist is different from an automatically generated directory page with the brand in a list. Record the source, topic, exact context and whether the description is correct. This creates a useful picture of where the brand is discussed and which audiences encounter it. It also helps identify misinformation or old details that may confuse a customer. A raw count without context can make a reputation look stronger or weaker than it really is.',
      'When a mention is inaccurate, approach the publisher with a clear correction and evidence. When it is positive and accurate, a thank-you can support a professional relationship. If a link would help readers find a cited study, service detail or public resource, explain the reader benefit rather than asking for a link as a favour. Some publishers will update an article and some will not. Respect their decision. Useful relationships create opportunities for future conversations, while repeated demands can damage trust with the people whose coverage matters.',
      'Compare mentions with other signs of reach over time. Look for direct visits, branded searches, referral sessions and enquiries that mention a particular publication. These measures will not prove that one mention caused a sale, but together they can show whether coverage reaches the intended audience. Share accurate coverage with staff so they can understand how customers may first hear about the business. Keep the company website clear enough that someone who searches the name after reading an article can quickly confirm the service, expertise and next step. A small, accurate mention log is more useful than a large list with no dates or context.'
    ],
    'digital-pr-vs-link-building'=>[
      'A campaign brief should connect the asset to a real reader question. Write down the intended audience, the fact or insight being shared and why it is timely or useful. Check the evidence before outreach: can the team explain where the data came from, reproduce the key numbers and answer reasonable questions? If not, improve the asset first. A clear brief helps decide whether the work belongs in a press pitch, a direct resource outreach programme or a quieter partnership with an organisation that serves the right audience.',
      'Personalisation does not mean writing a long introduction for every contact. It means showing that the pitch is relevant. Mention a recent article or beat, offer one concrete point and make the source easy to inspect. Keep the headline factual and avoid claiming that a small survey proves how an entire market behaves. If a publisher asks for more information, respond promptly with source details. If there is no reply, a polite follow-up is enough. A useful relationship should feel like a professional exchange, not a sequence of messages designed to force a link. Keep your source material open and easy to check.',
      'A campaign review should include what did not work. Perhaps the story was too broad, the data was not timely, or the resource needed a clearer explanation. Note which recipients engaged and whether the coverage reached likely customers. Keep strong assets available after the initial outreach so sales, support and future writers can use them. A durable result may be an ongoing relationship or a resource people continue to reference, not only a burst of links in a monthly report. This makes the next campaign more grounded and less dependent on chasing volume.'
    ],
    'title-tag-optimization-best-practices'=>[
      'A small title audit can begin with a spreadsheet of important URLs, current titles, page topics and the queries each page serves. Look for duplicates, vague phrases and titles that describe an old version of the page. Do not try to fix every URL at once. Prioritise pages that matter to customers and already receive impressions. Confirm the page purpose with the person responsible for the content before changing a carefully chosen title; an SEO edit should not misrepresent a service or remove a useful distinction.',
      'When writing, read the title beside the page heading and the first screen of content. They should tell a consistent story. If the title promises a local audit but the page describes general consulting, visitors may feel misled even if the wording attracts a click. The same applies to dates: include a year only when the page is genuinely maintained for that year. Search engines can rewrite a title when it appears inaccurate, so clear alignment between the title, heading and content is more durable than trying to control every displayed character.',
      'For descriptions, explain the benefit in terms the page can deliver. A useful product description may mention what the item does, who it suits and an important choice such as size or material. A service description can state the work included and the type of business it helps. Review the wording on a narrow phone screen and trim repeated phrases. If the page changes substantially, update the description too. Good metadata is part of maintaining the page, not a one-time field that can be forgotten after publication.'
    ],
    'internal-linking-strategy-seo'=>[
      'A useful first step is to draw the main topics and their supporting pages. Mark which page explains the subject broadly, which pages answer specific questions and which pages help someone choose a service. This simple map can reveal missing connections and pages that compete for the same purpose. It also helps writers link articles consistently as the site grows. A diagram does not need to be complex; even a short list of parent topics and related URLs can guide updates and onboarding for new contributors.',
      'Use links where a reader would naturally want more detail. If a paragraph introduces a technical term, link to a clear explanation. If a guide discusses an implementation step, a relevant service page may be the next useful stop. Avoid adding a link to every repetition of the same phrase. One well-placed link can be enough. Make sure the destination works, loads securely and matches the promise made by its anchor text. A link labelled “pricing” should not lead to a general homepage with no pricing information.',
      'Prioritise maintenance after site changes. When a page URL changes, update internal references rather than relying on redirects forever. When content is merged, make sure links lead to the new complete resource and not a removed fragment. Review broken links and orphan pages in a crawl, then check each case manually. A tool can flag a path, but a person needs to decide whether a visitor benefits from the connection. This steady maintenance keeps the site easy to explore and prevents small editorial changes from leaving important pages isolated.'
    ]
  ];
  /* Previous inline article records were replaced by the UTF-8 article source. */
  /*
  $articles=[
    'voice-search-local-seo'=>['Voice Search and Local SEO: What â€œNear Meâ€ Queries Actually Need','Local SEO','Voice searches tend to sound like real questions: â€œWho can repair a leaking tap near me?â€ Local visibility depends on giving search engines a clear, consistent answer about the business, its services and the areas it serves.','Build a reliable local foundation','Keep your Google Business Profile complete and aligned with your website. Use the same business name, address and phone number wherever they appear, choose accurate service categories, and make opening hours easy to confirm.','Write for spoken intent','Create concise service and location pages that answer practical questions in natural language. For example, a plumbing page can state the emergency service area, response availability and the problems handled. Add LocalBusiness and Service structured data only when it accurately describes visible page content.','Earn confidence through real customer care','Ask customers for honest reviews and respond with specific, useful replies. Monitor calls, direction requests and qualified leads alongside rankings; those actions show whether local discovery is helping the business.','Voice search rewards clear local facts and useful answers. Make the business easy to understand everywhere, then keep the profile, pages and customer experience current.','assets/images/blog-seo-strategy.webp','October 12, 2026'],
    'multi-location-seo-cannibalization'=>['Multi-Location SEO: How to Avoid Cannibalization Across City Pages','Local SEO','A page for every city can broaden local reach, but near-identical pages often compete with each other and offer little value to visitors. A stronger multi-location strategy begins with real differences between locations.','Give each page a distinct job','Map services and search intent by location before creating URLs. Each page should explain what is genuinely available there, who it serves and how customers can reach that branch. A unique address, staff, booking process or local service detail provides useful substance.','Connect location pages to the right branch','Use clear navigation from a locations hub, link service pages to relevant branches, and keep each page title and heading specific. Avoid swapping only the city name in a repeated template; that makes it hard for both people and search engines to distinguish pages.','Measure overlap before pruning','Review queries and landing pages in Search Console. If multiple pages repeatedly appear for the same intent, compare their content and internal links, then consolidate only when one page can serve both audiences better.','Distinct location pages serve distinct customers. Build pages around real local differences, link them clearly and use query data to resolve genuine overlap.','assets/images/seo-workspace.webp','October 11, 2026'],
    'review-response-local-seo'=>['Review Response Strategy: How Responding to Reviews Affects Local Rankings','Local SEO','A thoughtful review response does more than acknowledge feedback. It shows prospective customers that a business listens, handles problems and values the people it serves.','Make every response human','Thank the reviewer, mention a relevant detail and keep the tone calm. For a concern, acknowledge the experience and invite the person to continue the conversation privately. Never publish personal details or argue about a disputed account in public.','Use feedback to improve local pages and service','Reviews reveal the language customers use for services, staff and common questions. Look for recurring themes and address them in service descriptions or FAQs when they represent useful, verifiable information. Never insert keywords awkwardly into replies.','Create a sustainable routine','Assign review monitoring, set a reasonable response time and track recurring issues. Encourage honest feedback after completed work without offering rewards or pressuring customers to leave only positive reviews.','Consistent, specific responses build trust and help a local business learn. Treat reviews as customer conversations first and a source of service insight second.','assets/images/blog-seo-strategy.webp','October 10, 2026'],
    'ai-overviews-local-search'=>['How AI Overviews Are Changing Local Search Results in 2026','Local SEO','AI generated search summaries can change how people discover local businesses, but accurate business information and genuinely useful pages remain the foundation of visibility.','Make key facts easy to verify','Keep services, locations, hours and contact details consistent across your site and business profile. State what a business does and where it operates in plain language, and maintain a dedicated page for each meaningful service area.','Publish answerable local expertise','Useful pages explain process, availability, pricing factors and common customer questions. Support claims with first-hand examples and named expertise. Structured data can clarify visible information, but it cannot replace clear, trustworthy content.','Watch outcomes beyond impressions','Track qualified calls, bookings and visits alongside search impressions and clicks. Search layouts change, so compare performance over time and review which pages lead to meaningful customer actions.','Local visibility in changing search experiences starts with dependable facts, helpful service pages and a clear way to measure real enquiries.','assets/images/seo-workspace.webp','October 9, 2026'],
    'link-building-ai-search-citations'=>['Why Link Building for AI Search Citations Is Different From Traditional SEO','GEO & SEO','Links still help people and search systems discover trusted sources. In AI search, the broader challenge is making expertise clear, attributable and corroborated across the web.','Build evidence that can be cited','Publish original research, practical guidance and named expert commentary. Make authorship and source material easy to find, and state claims precisely so another publisher can reference them accurately.','Earn relevant editorial coverage','Pitch a useful finding or perspective to publications that cover the subject. A contextual citation from a credible source can introduce readers and reinforce expertise; a large volume of unrelated placements rarely does either well.','Keep measurement grounded','Track referral visits, branded demand, relevant mentions and citations in the search experiences your audience uses. Treat these as complementary signals, not a guaranteed ranking formula.','Strong AI search visibility grows from useful expertise and credible references. Earn links by giving publishers something accurate and valuable to cite.','assets/images/blog-seo-strategy.webp','October 8, 2026'],
    'toxic-backlinks-disavow'=>['Toxic Backlinks Disavow Guide: How to Identify and Disavow Them Safely','Off-Page SEO','A sudden batch of suspicious links can look alarming, but many low-quality links appear naturally and do not require intervention. Disavowal is a cautious tool for specific situations, not routine backlink housekeeping.','Review evidence before acting','Inspect referring domains, link context and timing in backlink tools and Search Console. Look for a deliberate pattern of manipulative links, such as paid placements or link schemes, and check whether there is a manual action. Automated toxicity scores alone are not proof.','Use disavowal carefully','If there is a substantial, documented scheme and cleanup is not possible, prepare a precise domain or URL list and verify it before submission. Keep a dated copy of the file and record the reasoning. Do not remove legitimate links simply because a tool labels them risky.','Prioritise prevention and recovery','Stop manipulative link activity, request removal where practical and monitor Search Console for messages. A disavow file does not guarantee an immediate ranking change.','Careful diagnosis protects valuable links and focuses effort on real risk. Document the evidence, use the tool only when warranted and continue earning relevant editorial coverage.','assets/images/seo-workspace.webp','October 7, 2026'],
    'unlinked-brand-mentions-seo'=>['Unlinked Brand Mentions SEO: How Brand Mentions Without Links Still Help','Off-Page SEO','A brand mention without a hyperlink can still introduce a company to readers and reinforce the context around its expertise. It is valuable attention, though it should not be treated as a direct substitute for a link.','Make the entity easy to identify','Use a consistent brand name and provide clear About, author and contact information. Keep core business details accurate so publishers and readers can distinguish the company from similarly named organisations.','Turn useful mentions into relationships','When a relevant publication mentions the brand, thank the author and share any useful correction or supporting evidence. If a link would help readers reach a cited resource, make a polite request without demanding coverage.','Measure more than link counts','Record relevant mentions, referral traffic, branded searches and coverage from trusted sources. Review whether mentions reach the intended audience and support a coherent reputation.','Unlinked coverage can build awareness and corroborate expertise. Focus on credible context and relationships, while earning links when they genuinely help readers.','assets/images/blog-seo-strategy.webp','October 6, 2026'],
    'digital-pr-vs-link-building'=>['Digital PR vs Traditional Link Building: What Works Better in 2026','Off-Page SEO','Digital PR and link building overlap, but they start from different work. One develops stories and relationships that earn coverage; the other describes a broader set of ways to gain relevant links.','Choose the approach by the asset','A useful dataset, original survey or expert perspective can support a digital PR campaign. A partnership, resource page or niche publication may suit more direct outreach. In either case, the resource should offer genuine value to the audience.','Judge quality by relevance and trust','A relevant editorial mention can bring referral readers and strengthen brand credibility. Avoid campaigns built around guaranteed placements, paid link schemes or mass-produced outreach that ignores publication standards.','Connect coverage to business goals','Track coverage quality, referral engagement, relevant links and branded demand. Set realistic expectations: editorial outcomes depend on the story and publisher, and no placement can guarantee rankings.','Use digital PR when there is a story worth sharing and broader outreach when a useful resource fits a specific audience. Earn attention through relevance, evidence and sound editorial practice.','assets/images/seo-workspace.webp','October 5, 2026'],
    'title-tag-optimization-best-practices'=>['Title Tag and Meta Description Best Practices for 2026 Search Results','On-Page SEO','Search snippets are often a personâ€™s first impression of a page. A clear title and accurate description help visitors decide whether the page matches their need, even when search engines sometimes rewrite the display.','Write a specific title','Lead with the pageâ€™s main subject and distinguish it with a meaningful benefit or qualifier. For example, â€œTechnical SEO Audit: Crawl, Indexing and Speed Reviewâ€ tells more than a repeated brand slogan. Keep titles concise enough to scan and unique across important pages.','Make the description match the page','Summarise what the visitor will find and who it helps. Use natural language, include useful specifics and avoid promises the content cannot fulfil. A service page might state its scope and audience; an article description can preview the practical answer.','Review snippets with real data','Use Search Console to find pages with impressions but weak clicks, then test clearer wording while keeping the page content aligned. Recheck after enough data has accumulated and do not expect metadata alone to raise rankings.','Strong metadata sets accurate expectations. Write a distinct title and useful description for each important page, then refine them based on search performance.','assets/images/blog-seo-strategy.webp','October 4, 2026'],
    'internal-linking-strategy-seo'=>['Internal Linking Strategy SEO: How Many Links Is Too Many on One Page','On-Page SEO','There is no universal ideal number of internal links. A useful link appears where a reader needs the next step and helps search engines understand how the siteâ€™s topics and pages connect.','Build a clear topic path','Connect broad guides to focused supporting articles and relevant service pages. Use descriptive anchor text that previews the destination, such as â€œlocal SEO checklist,â€ instead of repeating generic phrases everywhere.','Prioritise important destinations','Link to key pages from relevant, well visited content and keep navigation paths sensible. Check for orphan pages, broken links and pages buried several clicks deep. Remove links that distract or point to outdated destinations.','Audit links in context','Review a crawl alongside analytics and Search Console. Ask whether each link helps a visitor, whether the target is the best next step and whether the surrounding paragraph explains the relationship.','Let usefulness guide link count. A coherent, maintained internal network helps visitors explore and gives important pages clear context throughout the site.','assets/images/seo-workspace.webp','October 3, 2026']
  ]; */
  if(isset($articles[$slug])){$a=$articles[$slug];$extra=$articleExtensions[$slug]??['','',''];$post=['title'=>$a[0],'category'=>$a[1],'description'=>$a[2],'article_sections'=>[['heading'=>$a[3],'body'=>$a[4]."\n\n".$extra[0]],['heading'=>$a[5],'body'=>$a[6]."\n\n".$extra[1]],['heading'=>$a[7],'body'=>$a[8]."\n\n".$extra[2]]],'conclusion'=>$a[9],'author_name'=>'Shipra Chauhan','published_at'=>$a[11],'created_at'=>$a[11],'featured_image'=>$a[10]];}
  elseif(preg_match('/^[a-z0-9-]+$/',$slug)){$legacyFiles=glob(__DIR__.'/blog/'.$slug.'.html')?:[];if($legacyFiles){http_response_code(301);header('Location: '.$siteBasePath.'/blog/'.$slug.'.html');exit;}}
}
if(!$post){http_response_code(404);exit('Article not found.');}

$authorName = trim((string)($post['author_name'] ?? 'Shipra Chauhan')) ?: 'Shipra Chauhan';
$publishedRaw = $post['published_at'] ?? $post['created_at'] ?? 'now';
$publishedIso = date('Y-m-d', strtotime($publishedRaw ?: 'now'));
$publishedFormatted = date('F j, Y', strtotime($publishedRaw ?: 'now'));
$categoryLabel = trim((string)($post['category'] ?? '')) ?: 'SEO Strategy';

// Build Table of Contents and inject anchor IDs into headings without altering content
$makeHeadingId = static function (string $text, array &$usedIds): string {
  $base = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', strip_tags($text)), '-'));
  if ($base === '') $base = 'section';
  $id = $base;
  $n = 2;
  while (isset($usedIds[$id])) {
    $id = $base . '-' . $n;
    $n++;
  }
  $usedIds[$id] = true;
  return $id;
};

$tocItems = [];
$usedHeadingIds = [];
$renderedArticleHtml = '';

if (!empty($post['article_sections'])) {
  ob_start();
  foreach ($post['article_sections'] as $section) {
    $hText = (string)($section['heading'] ?? '');
    $hId = $makeHeadingId($hText, $usedHeadingIds);
    $tocItems[] = ['id' => $hId, 'text' => $hText, 'level' => 2];
    echo '<h2 id="' . e($hId) . '">' . e($hText) . "</h2>\n";
    foreach (preg_split('/\R\s*\R/', trim((string)str_replace('\\n\\n', "\n\n", (string)($section['body'] ?? '')))) as $para) {
      $paraTrim = trim($para);
      if ($paraTrim !== '') {
        echo '<p>' . nl2br(e($paraTrim)) . "</p>\n";
      }
    }
  }
  if (!empty($post['conclusion'])) {
    $cId = $makeHeadingId('Conclusion', $usedHeadingIds);
    $tocItems[] = ['id' => $cId, 'text' => 'Conclusion', 'level' => 2];
    echo '<div class="article-conclusion-box"><h2 id="' . e($cId) . '">Conclusion</h2><p>' . e($post['conclusion']) . "</p></div>\n";
  }
  $renderedArticleHtml = ob_get_clean();
} else {
  $rawContent = trim((string)($post['content'] ?? ''));
  if (preg_match('/<h[23]\b[^>]*>/i', $rawContent)) {
    $renderedArticleHtml = (string)preg_replace_callback(
      '/<(h[23])\b([^>]*)>(.*?)<\/\1>/is',
      static function (array $m) use (&$tocItems, &$usedHeadingIds, $makeHeadingId): string {
        $tag = strtolower($m[1]);
        $attrs = $m[2];
        $inner = $m[3];
        $plain = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('/\bid=["\']([^"\']+)["\']/i', $attrs, $idMatch)) {
          $hId = $idMatch[1];
          $usedHeadingIds[$hId] = true;
        } else {
          $hId = $makeHeadingId($plain, $usedHeadingIds);
          $attrs .= ' id="' . e($hId) . '"';
        }
        if ($plain !== '') {
          $tocItems[] = ['id' => $hId, 'text' => $plain, 'level' => ($tag === 'h3' ? 3 : 2)];
        }
        return '<' . $tag . $attrs . '>' . $inner . '</' . $tag . '>';
      },
      $rawContent
    );
  } else {
    ob_start();
    foreach (preg_split('/\R\s*\R/', $rawContent) as $paragraph) {
      $pTrim = trim($paragraph);
      if ($pTrim !== '') {
        echo '<p>' . nl2br(e($pTrim)) . "</p>\n";
      }
    }
    $renderedArticleHtml = ob_get_clean();
  }
}

// Topic-specific FAQs per article (4-5 unique Q&As per article)
$articleFaqsMap = [
  'voice-search-local-seo' => [
    ['q' => 'How do "near me" voice queries differ from typed local searches?', 'a' => 'Spoken searches are usually phrased as full questions with immediate intent, such as asking who is open right now or who handles a specific repair nearby. Pages need clear, conversational answers and accurate local contact details so voice assistants can identify the business confidently.'],
    ['q' => 'Should a business create separate pages for every small neighbourhood for voice search?', 'a' => 'No. Creating dozens of thin, repetitive neighbourhood pages dilutes quality. One strong, accurate page covering a real service area with genuine details about availability, dispatch, and services performs better and is easier to maintain.'],
    ['q' => 'Does LocalBusiness or Service schema guarantee voice assistant results?', 'a' => 'Structured data helps search systems confirm facts like address, hours, and services, but it only works reliably when it matches visible on-page content and an up-to-date Google Business Profile.'],
    ['q' => 'What mobile usability details matter most for voice search visitors?', 'a' => 'Make phone numbers tappable, keep opening hours easy to spot, avoid hiding key service facts inside images, and ensure booking or enquiry forms are short enough to complete on a phone.'],
    ['q' => 'How should a small business measure voice search progress?', 'a' => 'Track qualified phone calls, direction requests, bookings, and enquiry quality from local pages alongside search impressions, rather than relying on isolated rank checks from one device.'],
  ],
  'multi-location-seo-cannibalization' => [
    ['q' => 'When does a multi-location business actually need separate city pages?', 'a' => 'Create separate pages when a branch or office has distinct, verifiable details customers need—such as its own street address, opening hours, local staff, appointment process, or specific services offered there.'],
    ['q' => 'Why do template-swapped city pages cause keyword cannibalization?', 'a' => 'When multiple URLs share nearly identical copy with only the city name changed, search engines struggle to tell which page is the best match for a query, causing those pages to split ranking signals and trade places.'],
    ['q' => 'How can internal linking prevent branch pages from competing with each other?', 'a' => 'Use a clear locations hub that links to each genuine branch page, connect service pages to the specific offices that deliver them, and keep anchor text and page titles specific to each location.'],
    ['q' => 'How do you confirm whether two city pages are cannibalizing each other?', 'a' => 'Review Search Console performance data for queries where multiple location URLs repeatedly receive impressions for the same search intent, then inspect whether consolidating or differentiating the content serves visitors better.'],
    ['q' => 'What should happen when a branch closes or moves?', 'a' => 'Update site navigation, internal links, Google Business Profiles, and contact details together, and redirect or retire closed branch URLs so customers are not sent to an inactive location.'],
  ],
  'review-response-local-seo' => [
    ['q' => 'Do review responses directly boost local search rankings?', 'a' => 'Thoughtful responses demonstrate active customer care and build trust with prospective buyers. While replies themselves are not a shortcut to rankings, consistent engagement supports stronger conversion rates and local reputation.'],
    ['q' => 'Should you include target SEO keywords inside review replies?', 'a' => 'No. Stuffing city names or service keywords into replies reads unnaturally to customers. Keep replies human, specific to what the reviewer shared, and aligned with your brand tone.'],
    ['q' => 'How should a business respond to a negative or unfair review publicly?', 'a' => 'Acknowledge the customer’s concern calmly without arguing over details or sharing private information, and invite them to continue the conversation offline with a manager or support team.'],
    ['q' => 'How can customer reviews improve local SEO pages?', 'a' => 'Recurring praise or repeated questions in reviews reveal the exact words customers use for your services. Use verified themes to clarify service descriptions and FAQs on your website.'],
  ],
  'ai-overviews-local-search' => [
    ['q' => 'How do AI Overviews evaluate local businesses differently?', 'a' => 'AI-generated summaries synthesize facts across your website, business profile, and third-party listings. Clear, consistent business details and plain-language service explanations make your facts easier to verify accurately.'],
    ['q' => 'What information should every local service page include for AI visibility?', 'a' => 'State what the business does, the exact areas served, whether appointments are required, what a first visit involves, and what factors affect pricing, without hiding key details in PDFs.'],
    ['q' => 'Why is NAP and hours consistency critical for AI Overviews?', 'a' => 'Conflicting phone numbers, addresses, or opening hours between your contact page, service pages, and Google Business Profile reduce confidence in your business facts.'],
    ['q' => 'How should businesses measure impact when search summaries change clicks?', 'a' => 'Evaluate qualified phone calls, bookings, and form enquiries over time alongside search impressions, rather than reacting solely to layout changes in search results.'],
  ],
  'link-building-ai-search-citations' => [
    ['q' => 'Why do AI search engines care about citations as well as traditional backlinks?', 'a' => 'AI systems look for corroborated expertise—named authors, primary data, and credible third-party references—to decide which sources are trustworthy enough to cite in generated answers.'],
    ['q' => 'What makes original research more likely to be cited by journalists and AI systems?', 'a' => 'Publishing clear definitions, author attribution, sample scope, limitations, and reproducible findings directly alongside the insight makes it easy for writers to verify and reference accurately.'],
    ['q' => 'How is citation-focused outreach different from bulk link-building pitches?', 'a' => 'Effective outreach is short, tailored to a journalist’s or editor’s beat, and shares one concrete, verifiable finding without demanding a link in return.'],
    ['q' => 'How can you track the impact of AI search citations?', 'a' => 'Monitor referral traffic from cited articles alongside branded search demand, direct visits, and customer mentions, and request factual corrections with evidence if a third-party source misquotes your work.'],
  ],
  'toxic-backlinks-disavow' => [
    ['q' => 'Do most websites need to regularly disavow spammy backlinks?', 'a' => 'No. Search engines automatically ignore most low-quality, naturally occurring web noise. Disavowal is a cautious step reserved for deliberate manipulative link schemes or manual actions.'],
    ['q' => 'Are automated link toxicity scores enough reason to disavow a domain?', 'a' => 'No. Automated scores can flag legitimate publications or harmless directories. Always inspect referring domains, anchor text, link context, and site timelines manually before taking action.'],
    ['q' => 'What precautions should be taken before submitting a disavow file?', 'a' => 'Have a second person review the domain and URL list for accuracy, verify that no helpful editorial links are included, and archive the export alongside a dated decision note.'],
    ['q' => 'What should you check if traffic drops after a disavow or link audit?', 'a' => 'Inspect technical crawl/indexation issues, outdated content, seasonality, and stronger competitors in Search Console rather than assuming backlinks are the sole cause.'],
  ],
  'unlinked-brand-mentions-seo' => [
    ['q' => 'How do unlinked brand mentions help SEO and brand authority?', 'a' => 'Credible mentions without hyperlinks still introduce your brand to new audiences, corroborate your expertise as an entity, and can drive branded searches and direct visits.'],
    ['q' => 'Which brand mentions are worth tracking and logging?', 'a' => 'Focus on meaningful editorial coverage—such as trade articles quoting your team or industry roundups—rather than automated scraper directories with no real readership.'],
    ['q' => 'When is it appropriate to ask a publisher to add a link to a mention?', 'a' => 'Ask politely when a link genuinely helps readers reach a cited study, guide, or resource, and always respect the publisher’s editorial decision either way.'],
    ['q' => 'What should you do if an unlinked mention contains outdated or incorrect facts?', 'a' => 'Reach out to the author or editor with a brief, polite note and supporting evidence so they can update the information accurately for their readers.'],
  ],
  'digital-pr-vs-link-building' => [
    ['q' => 'What is the main difference between Digital PR and traditional link building?', 'a' => 'Digital PR starts with developing newsworthy stories, original data, or expert commentary to earn editorial coverage, whereas traditional link building covers broader outreach to place relevant resource links.'],
    ['q' => 'How do you choose between Digital PR and direct resource outreach?', 'a' => 'Match the tactic to the asset: original datasets, surveys, and timely commentary suit Digital PR pitches, while practical guides and niche tools often fit direct resource outreach and partnerships.'],
    ['q' => 'Why should businesses avoid guaranteed-placement link packages?', 'a' => 'Paid link schemes and mass-produced outreach ignore editorial standards, carry ranking risk, and rarely bring engaged referral readers or lasting brand credibility.'],
    ['q' => 'What metrics best reflect a successful Digital PR campaign?', 'a' => 'Evaluate publication relevance, referral engagement, quality editorial links, branded search growth, and whether the asset continues attracting references after initial outreach ends.'],
  ],
  'title-tag-optimization-best-practices' => [
    ['q' => 'How long should a title tag and meta description be in 2026?', 'a' => 'Keep titles concise enough to scan without cutting off the core subject (typically around 50–60 characters) and write clear, natural meta descriptions that fit comfortably on mobile screens.'],
    ['q' => 'Why does Google sometimes rewrite my title tag in search results?', 'a' => 'Search engines often rewrite titles that are stuffed with keywords, overly vague, duplicated across pages, or misaligned with the page’s main H1 heading and visible content.'],
    ['q' => 'How should you prioritize which pages to update first in a title audit?', 'a' => 'Start with important commercial or informational pages in Search Console that already earn strong impressions but have below-average click-through rates.'],
    ['q' => 'Should you include the current year in every SEO title tag?', 'a' => 'Only include a year when the page content is genuinely maintained and updated for that year; otherwise, outdated dates reduce trust and prompt search engines to rewrite the snippet.'],
  ],
  'internal-linking-strategy-seo' => [
    ['q' => 'Is there an exact ideal number of internal links per page?', 'a' => 'No. There is no universal link quota—add internal links wherever a reader naturally benefits from a deeper explanation or a relevant next step, without cluttering every repetition of a phrase.'],
    ['q' => 'What kind of anchor text works best for internal links?', 'a' => 'Use descriptive, natural anchor text that accurately previews the destination page, rather than generic phrases like "click here" or forcing identical exact-match keywords everywhere.'],
    ['q' => 'How do topic maps improve internal linking as a site grows?', 'a' => 'Mapping parent guides, supporting articles, and commercial service pages clarifies which pages should link together and prevents new posts from competing with existing pages or becoming orphans.'],
    ['q' => 'How often should internal links be audited?', 'a' => 'Check internal links whenever URLs change, content is merged, or pages are retired, and run periodic crawls to catch broken links, redirect chains, and orphan pages.'],
  ],
];

$articleFaqs = $articleFaqsMap[$slug] ?? [
  ['q' => 'What is the main focus of "' . $post['title'] . '"?', 'a' => $post['description']],
  ['q' => 'Who is this ' . $categoryLabel . ' guide written for?', 'a' => 'This guide is designed for business owners, marketers, and SEO practitioners looking for practical, sustainable improvements in ' . strtolower($categoryLabel) . '.'],
  ['q' => 'How should I apply the recommendations in this article?', 'a' => 'Start by auditing your current pages against the key sections above, prioritize high-impact fixes on core pages, and measure real outcomes such as qualified traffic and enquiries over time.'],
  ['q' => 'Can Shipra Chauhan help implement this ' . $categoryLabel . ' strategy?', 'a' => 'Yes. You can request a tailored SEO consultation via the Contact page to review your website, identify priority opportunities, and build an actionable roadmap.'],
];

// Dynamically build PROVEN STRATEGIES from the database + existing published articles
$allArticles = isset($articles) && is_array($articles) ? $articles : (require __DIR__ . '/blog-articles.php');
$dbStatusBySlug = [];
$provenSameCat = [];
$provenOther = [];

try {
  foreach (db()->query("SELECT slug, status FROM blogs") as $stRow) {
    $dbStatusBySlug[(string)$stRow['slug']] = (string)$stRow['status'];
  }
  $provStmt = db()->prepare("SELECT slug, title, category, description, featured_image FROM blogs WHERE status = 'published' AND slug != ? ORDER BY COALESCE(published_at, created_at) DESC");
  $provStmt->execute([$slug]);
  foreach ($provStmt->fetchAll() as $row) {
    $pSlug = (string)$row['slug'];
    $item = [
      'slug' => $pSlug,
      'title' => (string)$row['title'],
      'category' => trim((string)$row['category']) ?: 'SEO Strategy',
      'description' => (string)$row['description'],
      'image' => trim((string)$row['featured_image']) ?: 'assets/images/blog-seo-strategy.webp',
    ];
    if (strcasecmp($item['category'], $categoryLabel) === 0) {
      $provenSameCat[$pSlug] = $item;
    } else {
      $provenOther[$pSlug] = $item;
    }
  }
} catch (Throwable $ignored) {}

foreach ($allArticles as $aSlug => $aData) {
  if ($aSlug === $slug) continue;
  if (isset($dbStatusBySlug[$aSlug])) continue; // DB status (published/draft/unpublished) controls this slug
  $item = [
    'slug' => $aSlug,
    'title' => (string)$aData[0],
    'category' => (string)$aData[1],
    'description' => (string)$aData[2],
    'image' => (string)($aData[10] ?? ($aData[6] ?? 'assets/images/blog-seo-strategy.webp')),
  ];
  if (strcasecmp($item['category'], $categoryLabel) === 0) {
    $provenSameCat[$aSlug] = $item;
  } else {
    $provenOther[$aSlug] = $item;
  }
}
$provenStrategies = array_values($provenSameCat + $provenOther);
require_once __DIR__ . '/includes/seo.php';
ob_start(static function(string $html) use ($slug, $post): string { return seo_render_document($html, '/blog/' . rawurlencode($slug), $post); });
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?=e($post['title'])?> | Shipra Chauhan</title>
  <meta name="description" content="<?=e($post['description'])?>" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'" />
  <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" /></noscript>
  <link rel="preload" as="style" href="<?=e($siteBasePath)?>/css/styles.css?v=navbar-sharp-20261223" />
  <link rel="stylesheet" href="<?=e($siteBasePath)?>/css/styles.css?v=navbar-sharp-20261223" />
</head>
<body data-page="blog-detail">
  <!-- 1. Existing Website Navbar -->
  <header class="site-header">
    <div class="top-bar">
      <div class="container top-bar__inner">
        <div class="top-bar__left">
          <span class="top-bar__tagline"><span class="top-bar__dot" aria-hidden="true"></span>SEO Consultant &amp; Organic Growth Strategist</span>
        </div>
        <div class="top-bar__right">
          <a href="tel:+919718159724" class="top-bar__email top-bar__phone" aria-label="Call Shipra Chauhan"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" /></svg>+91 97181 59724</a>
          <a href="mailto:contact@shiprachauhan.com" class="top-bar__email">contact@shiprachauhan.com</a>
          <div class="top-bar__socials">
            <a href="https://www.linkedin.com" target="_blank" rel="noopener noreferrer" class="top-bar__social-link" aria-label="LinkedIn">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z" /></svg>
            </a>
            <a href="https://www.instagram.com" target="_blank" rel="noopener noreferrer" class="top-bar__social-link" aria-label="Instagram">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" /><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" /><line x1="17.5" y1="6.5" x2="17.51" y2="6.5" /></svg>
            </a>
          </div>
        </div>
      </div>
    </div>

    <nav class="navbar" aria-label="Main Navigation">
      <div class="container navbar__inner">
        <a href="<?=e($siteBasePath)?>/" class="brand">
          <span>Shipra Chauhan<span class="brand__sub">SEO Consultant</span></span>
        </a>
        <ul class="nav-menu">
          <li><a href="<?=e($siteBasePath)?>/" class="nav-link">Home</a></li>
          <li><a href="<?=e($siteBasePath)?>/about" class="nav-link">About</a></li>
          <li class="services-nav-item"><a href="<?=e($siteBasePath)?>/services" class="nav-link services-overview-link">Services</a><button type="button" class="services-menu-trigger" aria-label="Open services menu" aria-expanded="false" aria-controls="servicesMegaMenu"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg></button><div class="services-mega-menu" id="servicesMegaMenu" hidden><a href="<?=e($siteBasePath)?>/services/on-page-seo"><span>✦</span><strong>On-Page SEO</strong><small>Content, intent and page optimisation</small></a><a href="<?=e($siteBasePath)?>/services/technical-seo"><span>⌘</span><strong>Technical SEO</strong><small>Crawlability, speed and site health</small></a><a href="<?=e($siteBasePath)?>/services/off-page-seo"><span>↗</span><strong>Off-Page SEO</strong><small>Authority and trusted mentions</small></a><a href="<?=e($siteBasePath)?>/services/local-seo"><span>⌖</span><strong>Local SEO</strong><small>Be found in your service area</small></a><a href="<?=e($siteBasePath)?>/services/ecommerce-seo"><span>▣</span><strong>E-commerce SEO</strong><small>Product discovery and growth</small></a><a href="<?=e($siteBasePath)?>/services/geo-services"><span>✧</span><strong>GEO Services</strong><small>Visibility in generative search</small></a></div></li>
          <li><a href="<?=e($siteBasePath)?>/blog" class="nav-link is-active" aria-current="page">Blog</a></li>
          <li><a href="<?=e($siteBasePath)?>/contact" class="nav-link">Contact</a></li>
        </ul>
        <div class="nav-actions">
          <a href="<?=e($siteBasePath)?>/contact" class="btn btn--primary btn--sm">
            Let's Connect
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7" /></svg>
          </a>
          <button type="button" class="nav-toggle" aria-label="Open navigation menu" aria-expanded="false">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6" /><line x1="3" y1="12" x2="21" y2="12" /><line x1="3" y1="18" x2="21" y2="18" /></svg>
          </button>
        </div>
      </div>
    </nav>
  </header>

  <div class="mobile-drawer" aria-hidden="true">
    <div class="mobile-drawer__panel">
      <div class="mobile-drawer__links">
        <a href="<?=e($siteBasePath)?>/" class="mobile-drawer__link">Home</a>
        <a href="<?=e($siteBasePath)?>/about" class="mobile-drawer__link">About</a>
        <a href="<?=e($siteBasePath)?>/services" class="mobile-drawer__link">Services</a>
        <a href="<?=e($siteBasePath)?>/blog" class="mobile-drawer__link is-active">Blog</a>
        <a href="<?=e($siteBasePath)?>/contact" class="mobile-drawer__link">Contact</a>
      </div>
      <a href="<?=e($siteBasePath)?>/contact" class="btn btn--primary">Let's Connect</a>
    </div>
  </div>

  <main class="page-main">
    <div class="article-shell-outer">
      <article>
        <!-- 1. Top Article Information Box -->
        <header class="article-header-band">
          <div class="article-header-inner">
            <nav class="breadcrumb" aria-label="Breadcrumb">
              <a href="<?=e($siteBasePath)?>/">Home</a>
              <span aria-hidden="true">&gt;</span>
              <a href="<?=e($siteBasePath)?>/blog">Blog</a>
              <span aria-hidden="true">&gt;</span>
              <span><?=e($post['title'])?></span>
            </nav>

            <div class="article-meta-top">
              <span class="article-category-pill"><?=e($categoryLabel)?></span>
              <span class="article-meta-sep" aria-hidden="true">&middot;</span>
              <span>By <strong><?=e($authorName)?></strong></span>
              <span class="article-meta-sep" aria-hidden="true">&middot;</span>
              <time datetime="<?=e($publishedIso)?>"><?=e($publishedFormatted)?></time>
            </div>

            <h1 class="article-title"><?=e($post['title'])?></h1>
            <p class="article-lead"><?=e($post['description'])?></p>
          </div>
        </header>

        <!-- 2. Main Two-Column Article Layout -->
        <section class="article-main-grid" aria-label="Article Content">
          <aside class="article-left-col">
            <?php if(!empty($post['featured_image'])): ?>
            <figure class="article-featured-figure">
              <img src="<?=e($siteBasePath)?>/<?=e(ltrim($post['featured_image'], '/'))?>" alt="<?=e($post['title'])?>" class="article-cover" loading="eager" decoding="async" fetchpriority="high" width="800" height="450" />
            </figure>
            <?php endif; ?>

            <?php if(!empty($tocItems)): ?>
            <nav class="article-toc" aria-label="Table of Contents">
              <button type="button" class="article-toc__toggle" aria-expanded="true" aria-controls="articleTocList">
                <span>Table of Contents</span>
                <svg class="article-toc__chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
              </button>
              <ol class="article-toc__list" id="articleTocList">
                <?php foreach($tocItems as $toc): ?>
                <li class="article-toc__item<?=$toc['level'] === 3 ? ' article-toc__item--sub' : ''?>">
                  <a class="article-toc__link" href="#<?=e($toc['id'])?>"><?=e($toc['text'])?></a>
                </li>
                <?php endforeach; ?>
              </ol>
            </nav>
            <?php endif; ?>
          </aside>

          <div class="article-right-col">
            <div class="article-prose">
              <?=$renderedArticleHtml?>
            </div>
          </div>
        </section>
      </article>

      <!-- FAQ section -->
      <?php if(!empty($articleFaqs)): ?>
      <section class="article-faq-section" aria-label="Frequently Asked Questions">
        <div class="article-faq-inner">
          <div class="article-faq-header">
            <span class="eyebrow">Frequently Asked Questions</span>
            <h2>Clarity Starts Here</h2>
          </div>
          <div class="article-faq-list">
            <?php foreach($articleFaqs as $idx => $faq): ?>
            <div class="article-faq-item<?=$idx === 0 ? ' is-open' : ''?>">
              <button type="button" class="article-faq__btn" aria-expanded="<?=$idx === 0 ? 'true' : 'false'?>" aria-controls="articleFaqPanel<?=$idx?>">
                <span><?=e($faq['q'])?></span>
                <span class="article-faq__icon" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19" /><line x1="5" y1="12" x2="19" y2="12" /></svg></span>
              </button>
              <div class="article-faq__panel" id="articleFaqPanel<?=$idx?>"<?=$idx === 0 ? '' : ' hidden'?>>
                <p><?=e($faq['a'])?></p>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
      <?php endif; ?>

      <!-- 3. PROVEN STRATEGIES section -->
      <?php if(!empty($provenStrategies)): ?>
      <section class="article-proven-section" aria-label="PROVEN STRATEGIES">
        <div class="article-proven-header">
          <div>
            <span class="eyebrow">More SEO Insights</span>
            <h2>PROVEN STRATEGIES</h2>
          </div>
          <a href="<?=e($siteBasePath)?>/blog" class="service-card__link">View All Articles &rarr;</a>
        </div>
        <div class="article-proven-grid">
          <?php foreach($provenStrategies as $strat): ?>
          <article class="article-proven-card">
            <div class="article-proven-card__media">
              <img src="<?=e($siteBasePath)?>/<?=e(ltrim($strat['image'], '/'))?>" alt="<?=e($strat['title'])?>" loading="lazy" decoding="async" width="400" height="250" />
            </div>
            <div class="article-proven-card__body">
              <span class="article-proven-card__cat"><?=e($strat['category'])?></span>
              <h3 class="article-proven-card__title">
                <a href="<?=e($siteBasePath)?>/blog/<?=rawurlencode($strat['slug'])?>"><?=e($strat['title'])?></a>
              </h3>
              <p class="article-proven-card__excerpt"><?=e($strat['description'])?></p>
              <a href="<?=e($siteBasePath)?>/blog/<?=rawurlencode($strat['slug'])?>" class="service-card__link">Continue Reading &rarr;</a>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>
    </div>
  </main>

  <!-- 10. Existing website footer -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <a href="<?=e($siteBasePath)?>/" class="brand footer-brand">
            <span>Shipra Chauhan<span class="brand__sub" style="color:#FCE4EC;">SEO Consultant</span></span>
          </a>
          <p class="footer-desc">Helping businesses build strong search foundations, attract high-intent organic traffic, and grow sustainably through smart SEO strategies.</p>
        </div>
        <div>
          <h3 class="footer-heading">Quick Links</h3>
          <ul class="footer-links">
            <li><a href="<?=e($siteBasePath)?>/">Home</a></li>
            <li><a href="<?=e($siteBasePath)?>/about">About</a></li>
            <li><a href="<?=e($siteBasePath)?>/services">Services</a></li>
            <li><a href="<?=e($siteBasePath)?>/blog">Blog</a></li>
            <li><a href="<?=e($siteBasePath)?>/contact">Contact</a></li>
          </ul>
        </div>
        <div>
          <h3 class="footer-heading">SEO Services</h3>
          <ul class="footer-links">
            <li><a href="<?=e($siteBasePath)?>/services/on-page-seo">On-Page SEO</a></li>
            <li><a href="<?=e($siteBasePath)?>/services/technical-seo">Technical SEO</a></li>
            <li><a href="<?=e($siteBasePath)?>/services/off-page-seo">Off-Page SEO</a></li>
            <li><a href="<?=e($siteBasePath)?>/services/local-seo">Local SEO</a></li>
            <li><a href="<?=e($siteBasePath)?>/services/ecommerce-seo">E-commerce SEO</a></li>
            <li><a href="<?=e($siteBasePath)?>/services/geo-services">GEO Services</a></li>
          </ul>
        </div>
        <div>
          <h3 class="footer-heading">Contact Info</h3>
          <ul class="footer-links">
            <li><a href="mailto:contact@shiprachauhan.com">contact@shiprachauhan.com</a></li>
            <li><span>+91 97181 59724</span></li>
            <li><span>Remote / Worldwide Consulting</span></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <p>&copy; 2026 Shipra Chauhan. All rights reserved.</p>
        <p>SEO Consultant Portfolio</p>
      </div>
    </div>
  </footer>

  <button type="button" class="back-to-top" aria-label="Back to top">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 19V5M5 12l7-7 7 7" /></svg>
  </button>

  <script src="<?=e($siteBasePath)?>/js/main.js?v=services-movedown-20261223" defer></script>
</body>
</html>
