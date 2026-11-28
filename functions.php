<?php
// force UTF-8

if (!OFFSET_PATH) {

	// override some options to avoid conflits
	setOption('comment_form_toggle', false, true);
	setOption('comment_form_pagination', false, true);
	setOption('tinymce4_comments', null, true);
	setOption('user_logout_login_form', 1, true);
	setOption('gmap_display', 'show', true);

	// Check for mobile and set some options
	if (!extensionEnabled('mobileTheme')) {
		enableExtension('mobileTheme', 9999);
	}
	$isMobile = false;
	if (class_exists('mobile')) {
		$detect = new Mobile();
		if (($detect->isMobile()) && (!$detect->isTablet())) {
			$isMobile = true;
		} else {
			$isMobile = false;
		}
	}
	
	/*
	 * CHANGED FROM UPSTREAM zpBootstrap (zpBootstrap-light, 2026-11-27)
	 *
	 * Upstream switches thumbnail sizes by device:
	 *   phones:          image thumb 350x350, album thumb 720x360
	 *   tablets/desktop: image thumb 220x220, album thumb 360x180
	 *
	 * This fork uses the larger (phone) sizes for every device, because:
	 *
	 * 1. The cache manager cannot pre-build both sets. Its sizes come from the
	 *    stored theme options (thumb_size = 220) and from themeoptions.php, which
	 *    runs in the admin where this device check never happens. So the phone
	 *    sizes were never pre-cached, and the first phone visitor to each page
	 *    triggered image processing on the server.
	 *
	 * 2. The desktop sizes are too small for the layout. Image thumbs are
	 *    col-sm-3 (about 260 CSS px wide in a 1170 px container), so a 220 px
	 *    file is scaled UP by the browser and looks soft. On HiDPI ("retina")
	 *    laptops and monitors it is worse. Album thumbs are col-sm-4 (about
	 *    360 CSS px), so 360x180 is only sharp on 1x screens.
	 *
	 * 3. One set means fewer cached files per image (2 theme thumbs instead of 4)
	 *    and matches what the cache manager builds, so no page view ever has to
	 *    generate an image.
	 *
	 * Cost: desktop visitors download slightly larger thumbnails (a few KB each).
	 *
	 * Keep these values in sync with themeoptions.php (stored thumb options and
	 * the cacheManager::addCacheSize() entries).
	 *
	 * Suggestion for upstream: either use one set like this, or register both
	 * sets with the cache manager, or serve srcset so the browser picks the size.
	 */
	setOption('zpB_album_thumb_width', 720, false);
	setOption('zpB_album_thumb_height', 360, false);

	setOption('thumb_size', 350, false);
	setOption('thumb_crop_width', 350, false);
	setOption('thumb_crop_height', 350, false);

	// shortened news-title length still depends on the device (text only, no images)
	$zpB_shorten_title_size = $isMobile ? 26 : 50;
	
	$_zp_page_check = 'my_checkPageValidity';

	$_zenpage_enabled = extensionEnabled('zenpage');
	$_zenpage_news_enabled = ZP_NEWS_ENABLED;
	$_zenpage_pages_enabled = ZP_PAGES_ENABLED;
	/* if ($_zenpage_pages_enabled && is_Pages() && (getPageTitleLink() == 'guestbook')) {
		setOption('comment_form_addresses', 1, false);
	} */
}

function my_checkPageValidity($request, $gallery_page, $page) {
	if (($gallery_page == 'index.php') && (isset($isHomePage)) && ($isHomePage) && ($page != 1)) {
		return false;
	}
	if ($gallery_page == 'gallery.php') {
		$gallery_page = 'index.php';
	}
	return checkPageValidity($request, $gallery_page, $page);
}

/**
 * Returns different random pictures from gallery or an album
 * If there are less pictures as requested, returns this number of pictures
 * @param int $number Number of random pictures to return (default is 5)
 * @param string $option 'all' for gallery, else 'album' for an album (default is 'all')
 * @param string $album_filename full filename of album to use
 * @return an array of pictures, or false is there is no picture to return
 */
function zpB_getRandomImages($number = 5, $option = 'all', $album_filename = '') {
	if (function_exists('getImageStatistic')) {
		global $_zp_gallery;

		switch ($option) {
			case "all" :
				$number_max = $_zp_gallery->getNumImages(2);
				break;
			case "album" :
				if (!empty($album_filename)) {
					$album = AlbumBase::newAlbum($album_filename);
					$number_max = $album->getNumImages();
				}
				break;
		}

		$number = min($number, $number_max);
		$randomImageList = array();

		switch ($option) {
			case "all" :
				$randomImages = getImageStatistic($number, 'random', '');
				break;
			case "album" :
				$randomImages = getImageStatistic($number, 'random', $album_filename);
				break;
		}
		if (isset($randomImages)) {
			foreach ($randomImages as $randomImage) {
				$randomImageList[] = $randomImage;
			}
		}
		if (!empty($randomImageList)) {
			return $randomImageList;
		} else {
			return false;
		}
	}
	return false;
}

/**
 * Returns true if there is a next news page and false if there is not
 * @return bool
 */
function zpB_hasNextNewsPage() {
	global $_zp_zenpage, $_zp_page;

	$total_pages = getTotalNewsPages();
	if ($_zp_page < $total_pages) {
		return true;
	} else {
		return false;
	}
}

/**
 * Prints the URL of the next news page.
 *
 * @param string $text text for the URL
 * @param string $class Text for the HTML class
 */
function zpB_printNextNewsPageURL($text, $class = NULL) {
	global $_zp_zenpage, $_zp_page;

	if (zpB_hasNextNewsPage()) {
		echo '<a href="' . getNextNewsPageURL() . '" class="' . $class . '" >' . html_encode($text) . '</a>';
	} else {
		echo '<span class="disabledlink">' . html_encode($text) . '</span>';
	}
}

/**
 * Returns the source link of the video in the txt/htm/html file
 *
 * @param string $content content of a text file supposed to describe a link to an online video
 * @return string or false is there is no iframe with a link
 */
function zpB_getLink($content) {

	$link = false;
	$iframepattern = '/<iframe/';
	$urlpattern = '/src="([^"]+)"/';
	if (preg_match($iframepattern, $content)) {
		if (preg_match ($urlpattern, $content, $result)) {
			$link = pathurlencode($result[1]);
		}
	}
	return $link;
}

?>