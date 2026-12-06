<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Creates the 29 required pages (+ Methodology), menus, categories, starter services and FAQs. Never overwrites existing content. */
class DN_Seeder {

	public static function init(): void {
		add_action( 'admin_notices', function () {
			if ( current_user_can( 'manage_options' ) && ! get_option( 'dn_seeded' ) && isset( $_GET['page'] ) && 'destiny-numerric' === $_GET['page'] ) { // phpcs:ignore
				echo '<div class="notice notice-warning"><p>Run <strong>Site setup</strong> below to create all pages, menus and starter content.</p></div>';
			}
		} );
	}

	/* ---------- small HTML builders (classes come from assets/css/dn.css; fully editable in Elementor/Gutenberg) ---------- */
	private static function sec( string $title, string $html, string $cls = '' ): string {
		return '<section class="dn-section ' . $cls . '"><div class="dn-wrap">' . ( $title ? '<h2 class="dn-title">' . $title . '</h2>' : '' ) . $html . '</div></section>';
	}
	private static function cta( string $text = 'Your Numbers Have a Story. Let\'s Decode It Together.', string $btn = 'Book Your Consultation', string $slug = 'book-a-consultation' ): string {
		return '<section class="dn-section dn-bg-forest dn-center"><div class="dn-wrap"><h2 class="dn-title" style="color:#e6d29b">' . $text . '</h2><p><a class="dn-btn dn-btn-gold" href="/' . $slug . '/">' . $btn . '</a></p></div></section>';
	}
	private static function intro( string $h1, string $lead ): string {
		return '<section class="dn-section dn-bg-ivory"><div class="dn-wrap">[dn_breadcrumbs]<h1 class="dn-title">' . $h1 . '</h1><p style="max-width:760px;font-size:1.1rem;line-height:1.75">' . $lead . '</p></div></section>';
	}
	private static function disclaimer(): string {
		return '<p class="dn-hint"><em>Numerology is a traditional belief system and is not scientifically proven. It is offered for education, guidance and self-reflection, and does not guarantee success, wealth, health or marriage.</em></p>';
	}
	private static function paras( array $ps ): string { return implode( '', array_map( function ( $p ) { return '<p>' . $p . '</p>'; }, $ps ) ); }

	/* ---------- page definitions ---------- */
	private static function pages(): array {
		$calc = function ( $m, $h1, $lead, $body, $meta, $kw ) {
			return array( 'title' => $h1, 'meta' => $meta, 'kw' => $kw, 'content' => self::intro( $h1, $lead ) . self::sec( '', '[dn_calculator module="' . $m . '"]' ) . self::sec( 'How it works', $body . self::disclaimer(), 'dn-bg-ivory' ) . self::sec( 'Frequently asked questions', '[dn_faq limit="6"]' ) . self::cta( 'Want a personal reading of your numbers?' ) );
		};
		$info = function ( $h1, $lead, $sections, $meta, $kw, $extra = '' ) {
			$html = self::intro( $h1, $lead );
			foreach ( $sections as $i => $s ) { $html .= self::sec( $s[0], self::paras( (array) $s[1] ), $i % 2 ? 'dn-bg-ivory' : '' ); }
			return array( 'title' => $h1, 'meta' => $meta, 'kw' => $kw, 'content' => $html . $extra . self::cta() );
		};
		$legal = function ( $h1, $paras ) {
			$html = '<!-- REVIEW THIS POLICY WITH A LEGAL ADVISOR BEFORE LAUNCH -->' . self::intro( $h1, 'Last updated: ' . gmdate( 'j F Y' ) . '.' );
			foreach ( $paras as $p ) { $html .= '<section class="dn-section"><div class="dn-wrap"><h2>' . $p[0] . '</h2>' . self::paras( (array) $p[1] ) . '</div></section>'; }
			return array( 'title' => $h1, 'meta' => $h1 . ' for Destiny Numerric (destinynumerric.com).', 'kw' => '', 'content' => $html );
		};
		$svc_page = function ( $h1, $lead, $sections, $meta, $kw, $service ) use ( $info ) {
			$p = $info( $h1, $lead, $sections, $meta, $kw, self::sec( 'Book this consultation', '<p><a class="dn-btn dn-btn-gold" href="/book-a-consultation/?service=' . $service . '">Book Now</a> <a class="dn-btn dn-btn-outline" href="/contact-us/">Ask a Question First</a></p>' . self::disclaimer() ) );
			return $p;
		};

		$P = array();
		$P['home'] = array( 'title' => 'Home', 'meta' => 'Destiny Numerric offers professional Chaldean numerology consultations and free Driver, Conductor, Kua, Name Number and Lo Shu Grid calculators by Neeraj Kr Sharrma.', 'kw' => 'Chaldean Numerology', 'content' =>
			'[dn_hero]'
			. self::sec( 'Welcome to Destiny Numerric', '<p style="max-width:780px;font-size:1.1rem;line-height:1.75">Destiny Numerric is a Chaldean numerology practice that helps people explore their birth numbers, name vibrations and personal numerology profile. Chaldean numerology is an ancient system that studies the numbers in your date of birth and your name to describe personal characteristics, tendencies and life patterns. Our approach is transparent: every calculation is shown step by step, and every interpretation is presented as traditional guidance, not a promise.</p>', 'dn-bg-ivory' )
			. self::sec( 'Meet Your Numerologist', '<div class="dn-grid-cards"><div><span class="dn-eyebrow">Professional &amp; Certified Numerologist</span><h3 class="dn-title" style="font-size:1.8rem">Neeraj Kr Sharrma</h3><p>Neeraj combines the Chaldean tradition with a clear, practical approach to consultation, explaining the reasoning behind every number so that clients can reflect on it for themselves.</p><div class="dn-stats"><div class="dn-stat"><b>5+</b>Years of experience</div><div class="dn-stat"><b>300+</b>Clients</div><div class="dn-stat"><b>Chaldean</b>Expertise</div><div class="dn-stat"><b>1-to-1</b>Personalised consultation</div></div><a class="dn-btn dn-btn-gold" href="/about-neeraj-kr-sharrma/">Know More About Me</a></div></div>' )
			. self::sec( 'Free Numerology Tools', '[dn_tools]<p class="dn-center"><a class="dn-btn dn-btn-green" href="/numerology-calculator/">Open the Full Calculator</a></p>', 'dn-bg-ivory' )
			. self::sec( 'Our Services', '[dn_services limit="6"]<p class="dn-center"><a class="dn-btn dn-btn-outline" href="/numerology-consultation-services/">View All Services</a></p>' )
			. self::sec( 'How Numerology Works', '<div class="dn-grid-cards"><div class="dn-card"><h3>1. Birth date</h3><p>Your Driver Number comes from your day of birth and your Conductor Number from every digit of your full date of birth.</p></div><div class="dn-card"><h3>2. Name vibration</h3><p>In Chaldean numerology each letter carries a value from 1 to 8. Adding them gives a compound number, which reduces to a root number.</p></div><div class="dn-card"><h3>3. Interpretation</h3><p>Each number is linked to traditional characteristics. We read these together and explain them clearly, without exaggeration.</p></div></div>', 'dn-bg-ivory' )
			. self::sec( 'Why Choose Destiny Numerric?', '<div class="dn-grid-cards"><div class="dn-card"><h3>Professional guidance</h3><p>Consultations led by a certified numerologist.</p></div><div class="dn-card"><h3>Personalised analysis</h3><p>Your chart is read for you, not copied from a template.</p></div><div class="dn-card"><h3>Transparent methodology</h3><p>Rules are published and every step is shown. <a href="/calculation-methodology/">Read our methodology</a>.</p></div><div class="dn-card"><h3>Client-focused</h3><p>Clear, respectful, honest guidance with no guarantees or fear-based claims.</p></div></div>' )
			. '[dn_testimonials heading="What Clients Say"]'
			. '[dn_latest_posts heading="Latest from the Numerology Blog" count="3"]'
			. self::cta() );

		$P['about-us'] = $info( 'About Destiny Numerric', 'Destiny Numerric is a numerology brand focused on Chaldean numerology education, free online tools and personal consultation.', array(
			array( 'Our purpose', 'We want numerology to be understandable. Many people see a single number with no explanation; we show the working, the method and the tradition behind it, so you can decide what is meaningful to you.' ),
			array( 'What we offer', 'Free calculators for Driver, Conductor, Kua, Chaldean Name Numbers and the Lo Shu Grid, an educational blog, and one-to-one consultations on personal numbers, name analysis, business names, careers, baby names and more.' ),
			array( 'Our principles', 'We keep Chaldean, Feng Shui (Kua) and other systems separate, never promise outcomes, and respect your privacy. Calculations on this site run in your browser.' ),
		), 'Learn about Destiny Numerric, a Chaldean numerology brand offering free calculators and professional consultations.', 'Professional Numerologist in India' );

		$P['about-neeraj-kr-sharrma'] = $info( 'About Neeraj Kr Sharrma', 'Professional & Certified Numerologist and founder of Destiny Numerric, with 5+ years of experience and 300+ clients served.', array(
			array( 'Background', 'Neeraj Kr Sharrma is a professional and certified numerologist specialising in Chaldean numerology and personalised consultation. [dn_founder]' ),
			array( 'Approach', 'Sessions are conversational and explanatory: your numbers are calculated openly, interpreted in context, and discussed in practical terms around names, careers and relationships.' ),
			array( 'Experience', '5+ years of practice and 300+ clients. Credentials and certification details can be added here from the WordPress editor.' ),
		), 'Meet Neeraj Kr Sharrma, a professional and certified Chaldean numerologist based in India.', 'Numerologist in Delhi' );

		$P['what-is-chaldean-numerology'] = $info( 'What is Chaldean Numerology?', 'Chaldean numerology is a traditional system, associated with ancient Babylon, that assigns numbers 1 to 8 to letters and reads the totals alongside birth numbers.', array(
			array( 'The Chaldean chart', 'Numbers 1–8 are assigned to letters (1: A, I, J, Q, Y · 2: B, K, R · 3: C, G, L, S · 4: D, M, T · 5: E, H, N, X · 6: U, V, W · 7: O, Z · 8: F, P). The number 9 is not assigned to any letter because it is traditionally considered sacred.' ),
			array( 'Compound and root numbers', 'The letters of a name are added to make a compound number (for example 19). Its digits are then added to make a single-digit root number (1 + 9 = 10 → 1). Chaldean practitioners read both.' ),
			array( 'Chaldean vs Pythagorean', 'Pythagorean numerology assigns 1–9 to letters in sequence and focuses on a single reduced number. The two systems give different results and we never mix them.' ),
			array( 'What it is — and is not', 'Numerology is a traditional belief system for reflection. It is not scientifically proven and cannot predict or guarantee events.' ),
		), 'Understand Chaldean numerology: the letter chart, compound numbers, root numbers and how it differs from Pythagorean numerology.', 'Chaldean Numerology', self::sec( 'Try it yourself', '[dn_calculator module="name"]' ) );

		$P['numerology-calculator'] = $calc( 'all', 'Free Chaldean Numerology Calculator', 'Calculate your Driver, Conductor, Kua and Chaldean Name Numbers and your Lo Shu Grid. Free, instant, and no registration needed.', self::paras( array( 'Choose a tab, enter your details and press Calculate. Everything is computed in your browser — your date of birth and name are not sent to our server.', 'Read our <a href="/calculation-methodology/">calculation methodology</a> to see exactly how each number is calculated.' ) ), 'Free Chaldean numerology calculator: Driver, Conductor, Kua, Chaldean name number and Lo Shu Grid with step-by-step working.', 'Chaldean Numerology Calculator' );
		$P['driver-number'] = $calc( 'driver', 'Driver Number Calculator', 'Your Driver Number (Moolank) comes from your day of birth and describes your core personality.', self::paras( array( 'Take the day of the month you were born and reduce it to a single digit. 15 → 1 + 5 = 6. 23 → 2 + 3 = 5. 29 → 2 + 9 = 11 → 1 + 1 = 2.', 'Planets follow the Indian/Chaldean-school convention: 1 Sun, 2 Moon, 3 Jupiter, 4 Rahu, 5 Mercury, 6 Venus, 7 Ketu, 8 Saturn, 9 Mars.' ) ), 'Free Driver Number calculator. Find your Moolank from your date of birth with step-by-step working and interpretation.', 'Driver Number Calculator' );
		$P['conductor-number'] = $calc( 'conductor', 'Conductor Number Calculator', 'Your Conductor Number (Bhagyank) is derived from every digit of your complete date of birth.', self::paras( array( 'Add all digits of DD/MM/YYYY, then reduce. 15/08/1990 → 1+5+0+8+1+9+9+0 = 33 → 3+3 = 6. We show the compound total (33) as well as the root (6).' ) ), 'Free Conductor Number calculator with compound total, root number, planet and interpretation.', 'Conductor Number Calculator' );
		$P['kua-number'] = $calc( 'kua', 'Kua Number Calculator', 'Find your Feng Shui Kua Number, your East or West Group and your favourable directions.', self::paras( array( 'Kua is a Feng Shui method, <strong>not</strong> a Chaldean calculation. Before 2000: males 10 − (sum of last two year digits, reduced), females (sum, reduced) + 5. From 2000: males 9 − (…), females (…) + 6. Kua 5 becomes 2 for males and 8 for females.', 'Li Chun (about 3–5 February) starts the Chinese solar year, so people born in January or early February belong to the previous year under the traditional method. You can switch to the simpler 1 January convention.' ) ), 'Free Kua Number calculator with Li Chun or 1 January option, East/West group and lucky directions.', 'Kua Number Calculator' );
		$P['name-numerology'] = $calc( 'name', 'Chaldean Name Number Calculator', 'Enter a name to see its compound and root number using the traditional Chaldean chart, letter by letter, and compare spellings side by side.', self::paras( array( 'Letters only are counted; spaces, hyphens and apostrophes are ignored. Each letter carries 1–8; the total is the compound number and its digits reduce to the root. No spelling is changed or recommended by the tool.' ) ), 'Free Chaldean name number calculator with letter-by-letter breakdown, compound and root numbers, and spelling comparison.', 'Chaldean Name Numerology Calculator' );
		$P['lo-shu-grid-calculator'] = $calc( 'loshu', 'Lo Shu Grid Calculator', 'Place the digits of your birth date on the traditional 4-9-2 / 3-5-7 / 8-1-6 grid and see present, missing and repeated numbers.', self::paras( array( 'Zeros are excluded; every other digit is counted, so repeats are shown. Planes and arrows are read from complete lines of the grid. An optional switch adds your Driver and Conductor numbers.' ) ), 'Free Lo Shu Grid calculator showing present, missing and repeated numbers, planes and arrows.', 'Lo Shu Grid Calculator' );
		$P['missing-numbers-analysis'] = $calc( 'loshu', 'Missing Numbers Analysis', 'Missing numbers are the digits from 1 to 9 that do not appear in your date of birth. Use the grid to see which ones are absent.', self::paras( array( 'In Lo Shu tradition a missing number is read as an area that may need conscious attention, not as a fault or a curse. Many people have several missing numbers.', 'Enter your birth date above: the “Missing numbers” section lists them, and the grid greys them out.' ) ), 'Find the missing numbers in your Lo Shu Grid and learn how traditional numerology reads them.', 'Missing numbers numerology' );
		$P['repeated-numbers-analysis'] = $calc( 'loshu', 'Repeated Numbers Analysis', 'A repeated number appears more than once in your birth date. Traditionally, repetition emphasises that number’s qualities.', self::paras( array( 'Enter your birth date above: the “Repeated numbers” and frequency table show how many times each digit occurs. Zeros are ignored.' ) ), 'Find repeated numbers in your birth date using the Lo Shu Grid, with frequency table.', 'Repeated numbers numerology' );

		$P['name-correction-analysis'] = $svc_page( 'Name Correction & Analysis', 'A considered review of your name’s Chaldean compound and root numbers alongside your Driver and Conductor numbers.', array(
			array( 'What we do', 'We calculate every spelling you currently use, compare totals with your birth numbers, and discuss options if you wish to explore them.' ),
			array( 'What we do not do', 'We do not change spellings arbitrarily, and we do not claim that any name guarantees success, wealth, health or marriage. Name analysis is a traditional interpretation, offered for reflection.' ),
			array( 'Try first', 'Use the free <a href="/name-numerology/">Chaldean Name Number Calculator</a> and compare spellings before booking.' ),
		), 'Name correction numerology consultation using the Chaldean system, with clear methodology and no guarantees.', 'Name Correction Numerology', 'name-correction-analysis' );
		$P['numerology-for-business'] = $info( 'Numerology for Business', 'Numerology can be used as one lens when choosing a business name, launch date or mobile number — alongside market research and sound planning.', array(
			array( 'Where it is used', 'Business names (<a href="/business-name-numerology/">Business Name Numerology</a>), mobile numbers (<a href="/mobile-number-numerology/">Mobile Number Numerology</a>) and founder compatibility with the business name.' ),
			array( 'Our view', 'Numbers can be a thoughtful starting point for discussion. They do not replace a business plan, and we do not promise revenue or growth.' ),
		), 'Numerology for business: name, number and founder compatibility explained honestly by a Chaldean numerologist.', 'Business Name Numerology' );
		$P['business-name-numerology'] = $svc_page( 'Business Name Numerology', 'Compare the Chaldean compound and root numbers of your business name with the founder’s numbers.', array(
			array( 'How it works', 'We total the business name with the Chaldean chart, read the compound and root numbers and compare them with the owner’s Driver and Conductor numbers.' ),
			array( 'Free tool', 'Use the <a href="/name-numerology/">Name Number Calculator</a> and choose “Business Name”.' ),
		), 'Business name numerology using the Chaldean system: compound and root numbers and founder compatibility.', 'Business Name Numerology', 'business-name-numerology' );
		$P['mobile-number-numerology'] = $svc_page( 'Mobile Number Numerology', 'In numerology a mobile number’s digit total is read alongside your own numbers.', array(
			array( 'The idea', 'Digits are added and reduced to a single number, which is compared with your Driver and Conductor numbers. Practices differ between schools, so we explain our reasoning.' ),
			array( 'Consultation', 'Book a session and share the numbers you are considering.' ),
		), 'Mobile number numerology consultation: how digit totals are read against your birth numbers.', 'Mobile Number Numerology', 'personal-numerology-consultation' );
		$P['career-profession-numerology'] = $svc_page( 'Career & Profession Numerology', 'Explore career tendencies suggested by your Driver and Conductor numbers.', array(
			array( 'What the numbers suggest', 'Each number is traditionally linked with working styles — for example leadership, communication, analysis or service. We discuss these as tendencies to reflect on, not as fixed destinies.' ),
			array( 'Practical guidance', 'Sessions focus on strengths, challenges and how to use them in decisions you are already considering.' ),
		), 'Career and profession numerology guidance based on Driver, Conductor and name numbers.', 'Career Numerology', 'career-professional-guidance' );
		$P['relationship-compatibility'] = $info( 'Relationship Compatibility', 'Numerology compares two people’s Driver and Conductor numbers using a traditional chart of planetary friendships.', array(
			array( 'How compatibility is read', 'Numbers are described as friendly, neutral or challenging. Schools differ, and the chart is a conversation starter — real relationships depend on far more than numbers.' ),
			array( 'Get started', 'Calculate each person’s <a href="/driver-number/">Driver</a> and <a href="/conductor-number/">Conductor</a> numbers, then book a session to discuss them together.' ),
		), 'Numerology relationship compatibility explained using Driver and Conductor numbers.', 'Relationship numerology', self::sec( '', '<p><a class="dn-btn dn-btn-gold" href="/book-a-consultation/?service=personal-numerology-consultation">Book a Consultation</a></p>' ) );
		$P['baby-name-numerology'] = $svc_page( 'Baby Name Numerology', 'Shortlist baby names and see their Chaldean compound and root numbers alongside the baby’s date of birth.', array(
			array( 'How we help', 'Share the names you like and the date of birth; we calculate each spelling and explain what the numbers traditionally suggest. The final choice is always yours and your family’s.' ),
			array( 'Free tool', 'Compare spellings with the <a href="/name-numerology/">Name Number Calculator</a>.' ),
		), 'Baby name numerology consultation using Chaldean numbers, with transparent calculations.', 'Baby Name Numerology', 'baby-name-consultation' );

		$P['numerology-consultation-services'] = array( 'title' => 'Numerology Consultation Services', 'meta' => 'Professional numerology consultations: personal numbers, name correction, business names, career guidance, baby names and Lo Shu Grid analysis.', 'kw' => 'Professional Numerologist in India',
			'content' => self::intro( 'Numerology Consultation Services', 'One-to-one sessions with a certified Chaldean numerologist, online by phone or video.' ) . self::sec( '', '[dn_services limit="12"]' ) . self::sec( 'Before you book', self::paras( array( 'Sessions are for guidance and reflection. We do not guarantee outcomes. Prices are in Indian rupees and are shown on each service. See the <a href="/refund-and-cancellation-policy/">Refund &amp; Cancellation Policy</a>.' ) ), 'dn-bg-ivory' ) . self::cta() );
		$P['book-a-consultation'] = array( 'title' => 'Book a Consultation', 'meta' => 'Book an online numerology consultation with Neeraj Kr Sharrma. Choose a service, pick a slot and pay securely.', 'kw' => 'Numerologist in Delhi',
			'content' => self::intro( 'Book a Consultation', 'Choose a service, pick a date and time, and confirm. You will receive an email confirmation and a reminder before your session.' ) . self::sec( '', '[dn_booking]' ) . self::sec( 'Prefer to talk first?', '<p>WhatsApp us on <a href="https://wa.me/919212109360">+91 9212109360</a> or send an <a href="/contact-us/">enquiry</a>.</p>[dn_contact_form kind="enquiry"]', 'dn-bg-ivory' ) );
		$P['testimonials'] = array( 'title' => 'Testimonials', 'meta' => 'Read genuine client testimonials for Destiny Numerric numerology consultations.', 'kw' => '',
			'content' => self::intro( 'Client Testimonials', 'Only genuine reviews from clients who have agreed to their publication appear here.' ) . self::sec( '', '[dn_testimonials limit="24"]' ) . self::cta() );
		$P['blog'] = array( 'title' => 'Numerology Blog', 'meta' => 'Articles on Chaldean numerology, Driver and Conductor numbers, name numerology, Kua numbers and the Lo Shu Grid.', 'kw' => 'Chaldean Numerology', 'content' => '' );
		$P['contact-us'] = array( 'title' => 'Contact Us', 'meta' => 'Contact Destiny Numerric by WhatsApp +91 9212109360 or email info@destinynumerric.com.', 'kw' => '',
			'content' => self::intro( 'Contact Us', 'We reply within one working day.' ) . self::sec( '', '<div class="dn-grid-cards"><div>[dn_contact_details]</div><div>[dn_contact_form kind="contact"]</div></div>' ) );
		$P['faq'] = array( 'title' => 'FAQ', 'meta' => 'Frequently asked questions about Chaldean numerology, our calculators and consultations.', 'kw' => 'Chaldean Numerology',
			'content' => self::intro( 'Frequently Asked Questions', 'Answers to common questions about numerology, our tools and booking.' ) . self::sec( '', '[dn_faq]' ) . self::cta( 'Still have a question?', 'Contact Us', 'contact-us' ) );
		$P['calculation-methodology'] = array( 'title' => 'Calculation Methodology', 'meta' => 'How Destiny Numerric calculates Driver, Conductor, Kua, Chaldean Name Numbers and the Lo Shu Grid.', 'kw' => 'Chaldean Numerology Calculator',
			'content' => self::intro( 'Calculation Methodology', 'Every calculator on this site is transparent and reproducible. Different systems are never silently mixed.' )
			. self::sec( 'Driver Number (Chaldean/Indian school)', self::paras( array( 'Day of birth, reduced to one digit by repeated digit addition. Master numbers (11, 22) are reduced to 2 and 4.', 'Planets: 1 Sun, 2 Moon, 3 Jupiter, 4 Rahu, 5 Mercury, 6 Venus, 7 Ketu, 8 Saturn, 9 Mars.' ) ) )
			. self::sec( 'Conductor Number', self::paras( array( 'All digits of DD/MM/YYYY are added; the compound total is kept and then reduced to one digit.' ) ), 'dn-bg-ivory' )
			. self::sec( 'Kua Number (Feng Shui — separate system)', self::paras( array( 'Uses the last two digits of the birth year, reduced to one digit (r). Before 2000: male 10 − r, female r + 5. From 2000: male 9 − r, female r + 6. Results above 9 are reduced. Kua 5 becomes 2 (male) or 8 (female).', 'Year boundary: “Li Chun” starts the Chinese solar year (calculated here as about 3–5 February by a standard solar-term formula, to the day). Births on that day need an almanac to settle the exact hour. “1 January” uses the calendar year.' ) ) )
			. self::sec( 'Chaldean Name Number', self::paras( array( '1: A I J Q Y · 2: B K R · 3: C G L S · 4: D M T · 5: E H N X · 6: U V W · 7: O Z · 8: F P · 9: none. Only letters A–Z are counted (accents are normalised; spaces, hyphens, apostrophes and digits are ignored). The total is the compound number; its digits are added for the root number.' ) ), 'dn-bg-ivory' )
			. self::sec( 'Lo Shu Grid', self::paras( array( 'Digits of the birth date are placed on the grid 4-9-2 / 3-5-7 / 8-1-6. Zeros are excluded. Repeated digits are all counted. Optionally the Driver and Conductor numbers are added as extra digits.' ) ) )
			. self::sec( 'Privacy & disclaimer', self::paras( array( 'Calculations run in your browser; inputs are not transmitted. Numerology is a traditional belief system, not a science, and results are not predictions.' ) ), 'dn-bg-ivory' ) . self::cta() );

		$P['privacy-policy'] = $legal( 'Privacy Policy', array(
			array( 'Who we are', 'Destiny Numerric (www.destinynumerric.com), contact: info@destinynumerric.com.' ),
			array( 'Calculators', 'Calculator inputs (dates of birth, names) are processed in your browser and are not sent to or stored on our servers.' ),
			array( 'Information we collect', 'When you book a consultation or send an enquiry we collect your name, email, phone/WhatsApp number, optional date of birth and notes, only to deliver the service and respond to you. Payments are processed by Razorpay; we do not store card or UPI details.' ),
			array( 'Legal basis & your rights', 'We process data with your consent and to perform the service you request. You may ask us to access, correct or delete your data, or withdraw consent, by emailing info@destinynumerric.com. We aim to comply with the Digital Personal Data Protection Act, 2023 (India) and apply GDPR principles for visitors from the EU/UK.' ),
			array( 'Cookies & analytics', 'We may use Google Analytics 4 with IP anonymisation to understand site usage. You can block analytics cookies in your browser.' ),
			array( 'Retention & security', 'Booking records are kept only as long as needed for service and legal obligations. Data is stored on secured servers with restricted access. We never sell personal data.' ),
		) );
		$P['terms-and-conditions'] = $legal( 'Terms & Conditions', array(
			array( 'Services', 'Destiny Numerric provides numerology information, free calculators and paid consultations for education, guidance and self-reflection.' ),
			array( 'No guarantees', 'Numerology is a traditional belief system and is not scientifically proven. We do not guarantee any outcome, including success, wealth, health, marriage or business results.' ),
			array( 'Bookings & payments', 'A booking is confirmed when payment (where applicable) is received or when we confirm it by message. Prices are in Indian rupees and may change without affecting confirmed bookings.' ),
			array( 'Your responsibilities', 'Please provide accurate details and attend at the booked time. Decisions you make remain your own responsibility.' ),
			array( 'Intellectual property', 'Site content, calculators and reports are owned by Destiny Numerric and may not be copied for commercial use without permission.' ),
			array( 'Governing law', 'These terms are governed by the laws of India. Courts in Delhi have jurisdiction.' ),
		) );
		$P['disclaimer'] = $legal( 'Disclaimer', array(
			array( 'Not professional advice', 'Information and consultations are not a substitute for professional medical, legal, financial or psychological advice. Please consult a qualified professional for such matters.' ),
			array( 'Traditional belief system', 'Numerology, Lo Shu and Kua interpretations are traditional and cultural. They are not scientifically proven predictions. Different schools give different readings.' ),
			array( 'Accuracy', 'We test our calculators carefully, but results are provided “as is”. Interpretations are general and may not apply to every individual.' ),
		) );
		$P['refund-and-cancellation-policy'] = $legal( 'Refund & Cancellation Policy', array(
			array( 'Rescheduling', 'You may reschedule a consultation free of charge up to 24 hours before the booked time by messaging us on WhatsApp or email.' ),
			array( 'Cancellation & refunds', 'If you cancel more than 24 hours before the session, you will receive a full refund to your original payment method within 5–7 working days. Cancellations within 24 hours, or no-shows, are not refundable but may be rescheduled once at our discretion.' ),
			array( 'If we cancel', 'If we need to cancel, you can choose a new time or receive a full refund.' ),
			array( 'Delivered reports', 'Because consultation time and written reports are delivered services, they are not refundable once delivered, except where required by law.' ),
		) );
		return $P;
	}

	private static function faqs(): array {
		return array(
			array( 'What is Chaldean numerology?', 'It is a traditional numerology system that assigns the numbers 1 to 8 to letters and reads the totals of a name together with your date of birth numbers. Number 9 is not assigned to any letter.' ),
			array( 'Is numerology scientifically proven?', 'No. Numerology is a traditional belief system. We present it for education and self-reflection and never as a guaranteed prediction.' ),
			array( 'What is the difference between Driver and Conductor numbers?', 'The Driver Number comes from your day of birth only. The Conductor Number comes from adding every digit of your full date of birth.' ),
			array( 'Is the Kua Number part of Chaldean numerology?', 'No. Kua comes from Feng Shui. We calculate it separately and never combine it with Chaldean numbers.' ),
			array( 'Why does Kua depend on gender and on Li Chun?', 'The traditional formula uses different arithmetic for males and females, and the Chinese solar year begins at Li Chun (about 3–5 February), so January births belong to the previous year in the traditional method. You can choose a simple 1 January convention if you prefer.' ),
			array( 'Are the calculators free and private?', 'Yes. They are free, need no registration, and run in your browser, so your date of birth and name are not sent to our server.' ),
			array( 'Can a name change guarantee success?', 'No. No name can guarantee success, wealth, health or marriage. Name analysis is a traditional interpretation to reflect on.' ),
			array( 'How do I book a consultation?', 'Open the Book a Consultation page, choose a service, pick a slot and complete payment. You will get an email confirmation and a reminder.' ),
			array( 'Can I reschedule or cancel?', 'Yes. Please see our Refund & Cancellation Policy for details.' ),
			array( 'Where are you based?', 'Destiny Numerric is based in India, and consultations are conducted online.' ),
		);
	}

	private static function services(): array {
		return array(
			array( 'Personal Numerology Consultation', 'personal-numerology-consultation', 'A full reading of your Driver, Conductor and name numbers with practical discussion.', '★' ),
			array( 'Name Correction & Analysis', 'name-correction-analysis', 'Compare your current name and spellings using the Chaldean chart.', 'N' ),
			array( 'Business Name Numerology', 'business-name-numerology', 'Review a business name against the founder’s numbers.', 'B' ),
			array( 'Career & Professional Guidance', 'career-professional-guidance', 'Explore career tendencies suggested by your numbers.', 'C' ),
			array( 'Baby Name Consultation', 'baby-name-consultation', 'Shortlist baby names and see their Chaldean numbers.', 'b' ),
			array( 'Detailed Lo Shu Grid Analysis', 'detailed-lo-shu-grid-analysis', 'In-depth discussion of present, missing and repeated numbers and planes.', 'L' ),
		);
	}

	/* ---------- run ---------- */
	public static function run( bool $force ): void {
		$pages = self::pages(); $ids = array();
		foreach ( $pages as $slug => $def ) {
			$slug_real = 'home' === $slug ? 'home' : $slug;
			$existing  = get_page_by_path( $slug_real );
			if ( $existing ) { $ids[ $slug ] = $existing->ID; continue; }
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $def['title'], 'post_name' => $slug_real, 'post_content' => $def['content'] ), true );
			if ( is_wp_error( $id ) ) { continue; }
			$ids[ $slug ] = $id;
			update_post_meta( $id, 'rank_math_description', $def['meta'] );
			update_post_meta( $id, 'rank_math_title', ( 'Home' === $def['title'] ? 'Destiny Numerric – Professional Chaldean Numerologist in India' : $def['title'] . ' | Destiny Numerric' ) );
			if ( $def['kw'] ) { update_post_meta( $id, 'rank_math_focus_keyword', $def['kw'] ); }
		}

		if ( isset( $ids['home'], $ids['blog'] ) ) {
			update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $ids['home'] ); update_option( 'page_for_posts', $ids['blog'] );
		}
		update_option( 'permalink_structure', '/%postname%/' );
		update_option( 'blogdescription', DN_Settings::get( 'tagline' ) );
		foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
			$p = get_page_by_path( $slug, OBJECT, $type ); if ( $p ) { wp_delete_post( $p->ID, true ); } // remove WordPress dummy content
		}

		foreach ( array( 'Chaldean Numerology', 'Driver Numbers', 'Conductor Numbers', 'Name Numerology', 'Kua Number', 'Lo Shu Grid', 'Missing Numbers', 'Repeated Numbers', 'Business Numerology', 'Mobile Number Numerology', 'Career Numerology', 'Relationship Numerology' ) as $c ) { if ( ! term_exists( $c, 'category' ) ) { wp_insert_term( $c, 'category' ); } }

		if ( ! get_posts( array( 'post_type' => 'dn_service', 'post_status' => 'any', 'numberposts' => 1 ) ) ) {
			foreach ( self::services() as $i => $s ) {
				$id = wp_insert_post( array( 'post_type' => 'dn_service', 'post_status' => 'publish', 'post_title' => $s[0], 'post_name' => $s[1], 'post_excerpt' => $s[2], 'menu_order' => $i ) );
				if ( $id ) { update_post_meta( $id, '_dn_price', '' ); update_post_meta( $id, '_dn_icon', $s[3] ); } // blank = "price on request" until the owner sets prices
			}
		}
		if ( ! get_posts( array( 'post_type' => 'dn_faq', 'post_status' => 'any', 'numberposts' => 1 ) ) ) {
			foreach ( self::faqs() as $i => $f ) { wp_insert_post( array( 'post_type' => 'dn_faq', 'post_status' => 'publish', 'post_title' => $f[0], 'post_content' => $f[1], 'menu_order' => $i ) ); }
		}

		self::menus( $ids );
		update_option( 'dn_seeded', DN_VERSION );
	}

	private static function menus( array $ids ): void {
		$make = function ( $name ) { $m = wp_get_nav_menu_object( $name ); return $m ? null : wp_create_nav_menu( $name ); };
		$add = function ( $menu, $slug, $label, $parent = 0 ) use ( $ids ) {
			if ( ! isset( $ids[ $slug ] ) ) { return 0; }
			return wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => $label, 'menu-item-object' => 'page', 'menu-item-object-id' => $ids[ $slug ], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent ) );
		};
		$primary = $make( 'Primary Menu' );
		if ( $primary ) {
			$add( $primary, 'home', 'Home' );
			$a = $add( $primary, 'about-us', 'About' ); $add( $primary, 'about-us', 'About Us', $a ); $add( $primary, 'about-neeraj-kr-sharrma', 'About Neeraj Kr Sharrma', $a ); $add( $primary, 'what-is-chaldean-numerology', 'What is Chaldean Numerology?', $a ); $add( $primary, 'calculation-methodology', 'Calculation Methodology', $a );
			$c = $add( $primary, 'numerology-calculator', 'Free Calculators' ); foreach ( array( 'numerology-calculator' => 'All Calculators', 'driver-number' => 'Driver Number', 'conductor-number' => 'Conductor Number', 'kua-number' => 'Kua Number', 'name-numerology' => 'Name Numerology', 'lo-shu-grid-calculator' => 'Lo Shu Grid', 'missing-numbers-analysis' => 'Missing Numbers', 'repeated-numbers-analysis' => 'Repeated Numbers' ) as $s => $l ) { $add( $primary, $s, $l, $c ); }
			$sv = $add( $primary, 'numerology-consultation-services', 'Services' ); foreach ( array( 'numerology-consultation-services' => 'All Services', 'name-correction-analysis' => 'Name Correction & Analysis', 'numerology-for-business' => 'Numerology for Business', 'business-name-numerology' => 'Business Name Numerology', 'mobile-number-numerology' => 'Mobile Number Numerology', 'career-profession-numerology' => 'Career & Profession', 'relationship-compatibility' => 'Relationship Compatibility', 'baby-name-numerology' => 'Baby Name Numerology' ) as $s => $l ) { $add( $primary, $s, $l, $sv ); }
			$add( $primary, 'blog', 'Blog' ); $add( $primary, 'testimonials', 'Testimonials' ); $add( $primary, 'contact-us', 'Contact' ); $add( $primary, 'book-a-consultation', 'Book a Consultation' );
		}
		$footer = $make( 'Footer Menu' );
		if ( $footer ) { foreach ( array( 'about-us' => 'About Us', 'numerology-calculator' => 'Calculator', 'faq' => 'FAQ', 'contact-us' => 'Contact Us', 'privacy-policy' => 'Privacy Policy', 'terms-and-conditions' => 'Terms & Conditions', 'disclaimer' => 'Disclaimer', 'refund-and-cancellation-policy' => 'Refund & Cancellation' ) as $s => $l ) { $add( $footer, $s, $l ); } }
		$loc = get_theme_mod( 'nav_menu_locations', array() );
		$p = wp_get_nav_menu_object( 'Primary Menu' ); $f = wp_get_nav_menu_object( 'Footer Menu' );
		if ( $p && empty( $loc['primary'] ) ) { $loc['primary'] = $p->term_id; }
		if ( $f && empty( $loc['footer'] ) ) { $loc['footer'] = $f->term_id; }
		set_theme_mod( 'nav_menu_locations', $loc );
	}
}
