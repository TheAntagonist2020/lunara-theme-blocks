<?php
/**
 * The names on the ballot of 2027, the 99th Academy Awards (5.8.0).
 *
 * Until the nominations of January 21, 2027, a race holds the nominees of the
 * Critics Choice Awards, without the films that the Academy left out of its
 * shortlists of December 15, 2026, and with nominees of the Golden Globes where
 * a race would be short. A call of Lunara Film that is not here joins its race
 * by itself (inc/ballot.php).
 *
 * On January 21: put the nominees in, set `nominees` to true, and set `letter`
 * to 'b'. A ballot that a reader sent holds the letter and the places of the
 * names, so with the same letter a name keeps its place and a new one goes last.
 *
 * A film has its title, its IMDb number and the path of its poster at TMDB: the
 * English one with the title on it, looked at by eye. A review on this site that
 * has another poster wins.
 *
 * A race is named by its term in `oscar_pick_category`. A name is a film, or a
 * film with the people who stand for it. A race shows when Lunara Film calls it.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'year'     => 2027,
	'letter'   => 'a',
	'nominees' => false,
	'named'    => '2027-01-21', // The day of the nominations.
	'opens'    => '2027-03-14 23:00:00', // The show begins: 4 PM in Los Angeles, in UTC.
	'films'    => array(
		'all-of-a-sudden'   => array( 'All of a Sudden', 'tt36834996', '/7gap2MLgtb7XvfMkwlV1VHPARIs.jpg' ),
		'artificial'        => array( 'Artificial', 'tt37171180', '/zxsXhi17ItiLakD3mDFgU1C6SFf.jpg' ),
		'backrooms'         => array( 'Backrooms', 'tt26657236', '/rhGx6E3qRNMgj3i5su2oukNHwIQ.jpg' ),
		'behemoth'          => array( 'Behemoth!', 'tt36415529', '/bcyGYWfcXr0GnXewaE5gkvYy1iQ.jpg' ),
		'being-heumann'     => array( 'Being Heumann', 'tt15095848', '/ouGH1PS0xjDyfTQOhppn7QzJqQZ.jpg' ),
		'bola-negra'        => array( 'La Bola Negra', 'tt35511966', '/1RQ59MdEDsd3ArHJsf0luS6R6Dd.jpg' ),
		'club-kid'          => array( 'Club Kid', 'tt38058097', '/o1qMU0ZB5XDX8IXJFFu3AkhOqjh.jpg' ),
		'coyote'            => array( 'Coyote vs. Acme', 'tt1756855', '/kYDCl2y0VPvhT5eYWbMRInPoB03.jpg' ),
		'debut'             => array( 'The Debut', 'tt34718200', '/qk8qWJxM9hZSbSjSoEz0LAzcoPb.jpg' ),
		'digger'            => array( 'Digger', 'tt31450459', '/1ATXKrIPJyKNwnJ6lcG088Sa6zi.jpg' ),
		'disclosure-day'    => array( 'Disclosure Day', 'tt15047880', '/AnJ8IQJI23hNpYXVNaythu061Ru.jpg' ),
		'dune'              => array( 'Dune: Part Three', 'tt31378509', '/d43fvHQsIMa4kpyhKXw0haEJIvI.jpg' ),
		'elsinore'          => array( 'Elsinore', 'tt37363222', '/kohUtEueIVyDXC30MaOdi36aAwn.jpg' ),
		'fatherland'        => array( 'Fatherland', 'tt37304295', '/oNejN1l69nBF8LdQwy5FkAQZT44.jpg' ),
		'fjord'             => array( 'Fjord', 'tt35410859', '/3PPPIeSdeivjUn3O9RahGiaJ9b8.jpg' ),
		'godzilla'          => array( 'Godzilla Minus Zero', 'tt34384661', '/hSmIJluOJmTWvJs4d7kHRxjc8s8.jpg' ),
		'hoppers'           => array( 'Hoppers', 'tt26443616', '/pBDLAQTS2dvQ2lWMLX1NXXnWU0t.jpg' ),
		'i-love-boosters'   => array( 'I Love Boosters', 'tt30827810', '/4pNKIUFy7tkZiBx0rnSmG9ysRy.jpg' ),
		'invite'            => array( 'The Invite', 'tt14173636', '/b7Dr8Chzse8VagexAporUu2RtLx.jpg' ),
		'michael'           => array( 'Michael', 'tt11378946', '/dueFqKLvjftnELZaGYwY7xinfaI.jpg' ),
		'minotaur'          => array( 'Minotaur', 'tt37118301', '/bM37B5CuMWrPyGPpNsKzTGict4Q.jpg' ),
		'mouse'             => array( 'Mouse', 'tt13652154', '/1tbzK7hRU0ZBGfausD5xEZHp9ju.jpg' ),
		'obsession'         => array( 'Obsession', 'tt37287335', '/bRwnj8WEKBCvmfeUNOukJPwB43K.jpg' ),
		'odyssey'           => array( 'The Odyssey', 'tt33764258', '/5rhTDKUhPYvpdQIijFIs5VoWsON.jpg' ),
		'pickpocket'        => array( 'The Only Living Pickpocket in New York', 'tt36482679', '/zNh3rksFBTAGC426LBTwQlhehdB.jpg' ),
		'possible-love'     => array( 'Possible Love', 'tt37803364', '/dLz9yHeLw4x4sD0WTSNi7HuK2ke.jpg' ),
		'project-hail-mary' => array( 'Project Hail Mary', 'tt12042730', '/yihdXomYb5kTeSivtFndMy5iDmf.jpg' ),
		'ray-gunn'          => array( 'Ray Gunn', 'tt18270542', '/rpP29aOKpHy1FhX8OZQdUICEs2j.jpg' ),
		'rocky'             => array( 'I Play Rocky', 'tt11995650', '/xE5tY3lppZUyG7WKKThsuYHuAHr.jpg' ),
		'rose'              => array( 'Rose', 'tt25399154', '/4k3ph6BoeZr7IMiQx8ioEV8d9cJ.jpg' ),
		'tangles'           => array( 'Tangles', 'tt22183852', '/agQGw5Cux2CYaxI8UHlLbta2bgw.jpg' ),
		'toy-story'         => array( 'Toy Story 5', 'tt29355505', '/sfQtVlIHljToOwYjhe21KPGzZWK.jpg' ),
		'tuner'             => array( 'Tuner', 'tt33296751', '/5OvA3i9wZs5jHu0DCrfmXlzAM67.jpg' ),
		'wicker'            => array( 'Wicker', 'tt29611136', '/6FcBZOKvyrLCKGCyBG0ySCR4okt.jpg' ),
		'wild-horse-nine'   => array( 'Wild Horse Nine', 'tt15799564', '/dNJFRtVg3xLQ7dbNIQ55cmmIniD.jpg' ),
		'wildwood'          => array( 'Wildwood', 'tt2056785', '/snFM00mpNAfUzUtkdEW0uDEvXA0.jpg' ),
		'wuthering-heights' => array( 'Wuthering Heights', 'tt32897959', '/3YBce6dTh1D5oCMITXk2S5QhPt.jpg' ),
		'you-can-see'       => array( 'You Can See Everything', 'tt45368240', '/mVh3qkw2NUFxWWyF0G1hg2Wh0K5.jpg' ),
	),
	'races'    => array(
		'best-picture'                => array( 'dune', 'elsinore', 'rocky', 'invite', 'bola-negra', 'odyssey', 'possible-love', 'project-hail-mary', 'wild-horse-nine', 'you-can-see' ),
		'best-director'               => array(
			array( 'bola-negra', 'Javier Calvo and Javier Ambrossi' ),
			array( 'you-can-see', 'Nathan Fielder and Lance Oppenheim' ),
			array( 'wild-horse-nine', 'Martin McDonagh' ),
			array( 'odyssey', 'Christopher Nolan' ),
			array( 'dune', 'Denis Villeneuve' ),
			array( 'invite', 'Olivia Wilde' ),
		),
		'best-actor'                  => array(
			array( 'odyssey', 'Matt Damon' ),
			array( 'project-hail-mary', 'Ryan Gosling' ),
			array( 'rocky', 'Anthony Ippolito' ),
			array( 'wild-horse-nine', 'John Malkovich' ),
			array( 'behemoth', 'Pedro Pascal' ),
			array( 'elsinore', 'Andrew Scott' ),
			array( 'pickpocket', 'John Turturro' ),
		),
		'best-actress'                => array(
			array( 'disclosure-day', 'Emily Blunt' ),
			array( 'rose', 'Sandra Hüller' ),
			array( 'possible-love', 'Jeon Do-yeon' ),
			array( 'debut', 'Julianne Moore' ),
			array( 'obsession', 'Inde Navarrette' ),
			array( 'invite', 'Olivia Wilde' ),
		),
		'best-supporting-actor'       => array(
			array( 'artificial', 'Andrew Garfield' ),
			array( 'debut', 'Paul Giamatti' ),
			array( 'bola-negra', 'Guitarricadelafuente' ),
			array( 'odyssey', 'John Leguizamo' ),
			array( 'odyssey', 'Robert Pattinson' ),
			array( 'wild-horse-nine', 'Sam Rockwell' ),
		),
		'best-supporting-actress'     => array(
			array( 'invite', 'Penélope Cruz' ),
			array( 'odyssey', 'Anne Hathaway' ),
			array( 'odyssey', 'Samantha Morton' ),
			array( 'all-of-a-sudden', 'Tao Okamoto' ),
			array( 'mouse', 'Sophie Okonedo' ),
			array( 'you-can-see', 'Amanda Seyfried' ),
		),
		'best-original-screenplay'    => array(
			array( 'obsession', 'Curry Barker' ),
			array( 'debut', 'Jesse Eisenberg' ),
			array( 'club-kid', 'Jordan Firstman' ),
			array( 'rocky', 'Peter Gamble' ),
			array( 'wild-horse-nine', 'Martin McDonagh' ),
			array( 'artificial', 'Simon Rich' ),
		),
		'best-adapted-screenplay'     => array(
			array( 'bola-negra', 'Javier Calvo, Javier Ambrossi and Alberto Conejero' ),
			array( 'project-hail-mary', 'Drew Goddard' ),
			array( 'all-of-a-sudden', 'Ryusuke Hamaguchi and Léa Le Dimna' ),
			array( 'invite', 'Will McCormack and Rashida Jones' ),
			array( 'odyssey', 'Christopher Nolan' ),
			array( 'dune', 'Denis Villeneuve and Brian K. Vaughan' ),
		),
		'best-cinematography'         => array(
			array( 'wildwood', 'Caleb Deschanel' ),
			array( 'project-hail-mary', 'Greig Fraser' ),
			array( 'bola-negra', 'Gris Jordana' ),
			array( 'digger', 'Emmanuel Lubezki' ),
			array( 'dune', 'Linus Sandgren' ),
			array( 'odyssey', 'Hoyte van Hoytema' ),
		),
		'best-editing'                => array(
			array( 'obsession', 'Curry Barker' ),
			array( 'bola-negra', 'Alberto Gutiérrez' ),
			array( 'odyssey', 'Jennifer Lame' ),
			array( 'you-can-see', 'Adam Locke-Norton' ),
			array( 'project-hail-mary', 'Joel Negron' ),
			array( 'dune', 'Joe Walker' ),
		),
		'best-original-score'         => array(
			array( 'artificial', 'Damon Albarn' ),
			array( 'you-can-see', 'Ari Balouzian' ),
			array( 'odyssey', 'Ludwig Göransson' ),
			array( 'project-hail-mary', 'Daniel Pemberton' ),
			array( 'bola-negra', 'Raül Refree' ),
			array( 'dune', 'Hans Zimmer' ),
		),
		'best-casting'                => array(
			array( 'club-kid', 'Carmen Cuba' ),
			array( 'wild-horse-nine', 'Sarah Halley Finn' ),
			array( 'bola-negra', 'Eva Leira and Yolanda Serrano' ),
			array( 'rocky', 'Rick Montgomery' ),
			array( 'odyssey', 'John Papsidera' ),
			array( 'being-heumann', 'Bernard Telsey and Adam Caldwell' ),
		),
		'best-production-design'      => array(
			array( 'odyssey', 'Ruth De Jong' ),
			array( 'digger', 'Dennis Gassner' ),
			array( 'wildwood', 'Nelson Lowry' ),
			array( 'backrooms', 'Danny Vermette' ),
			array( 'dune', 'Patrice Vermette' ),
			array( 'project-hail-mary', 'Charles Wood' ),
		),
		'best-costume-design'         => array(
			array( 'wuthering-heights', 'Jacqueline Durran' ),
			array( 'i-love-boosters', 'Shirley Kurata' ),
			array( 'bola-negra', 'Ana López Cobos' ),
			array( 'odyssey', 'Ellen Mirojnick' ),
			array( 'wicker', 'András Dániel Tóth and Attila Godena-Juhász' ),
			array( 'dune', 'Jacqueline West' ),
		),
		'best-makeup-and-hairstyling' => array( 'digger', 'dune', 'michael', 'odyssey', 'wicker' ),
		'best-visual-effects'         => array( 'dune', 'godzilla', 'odyssey', 'project-hail-mary', 'wildwood' ),
		'best-sound'                  => array( 'behemoth', 'dune', 'odyssey', 'project-hail-mary', 'tuner' ),
		'best-original-song'          => array(
			array( 'odyssey', '“When I’m Home”' ),
			array( 'toy-story', '“I Knew It, I Knew You”' ),
			array( 'bola-negra', '“La Nieve”' ),
			array( 'wildwood', '“The Better Part of Bravery”' ),
			array( 'debut', '“This City May Have Chewed Me Up (But It Hasn’t Spit Me Out)”' ),
			array( 'behemoth', '“Your God Is Sleeping”' ),
		),
		'best-international-feature'  => array( 'all-of-a-sudden', 'fatherland', 'fjord', 'bola-negra', 'minotaur', 'possible-love' ),
		'best-animated-feature'       => array( 'coyote', 'hoppers', 'ray-gunn', 'tangles', 'toy-story', 'wildwood' ),
	),
);
