<?php
/**
 * The pictures that somebody chose for the articles of the Journal that have no right upload of their own. Every one of
 * them was looked at in the size and the cut that a reader sees (5.16.0 for the articles that had only words, 5.17.0 for
 * a plain portrait, a picture that stood on more than one article, or the picture of another film).
 *
 * Since 5.20.0 a still is a real frame of the film: no art of a poster, and no photo that somebody took on the set. 10
 * articles keep an official photo, because TMDB has no frame of their film yet: 29559, 30400, 31488, 31620, 31631, 31768,
 * 31769, 31815, 31820 and 32211.
 *
 * Since 5.20.7 it is also the most striking frame that TMDB has: movement, scale, light, a strong color or a strange
 * composition goes before a plain face. A picture that shows the person or the moment of the headline stays.
 *
 * Article => the path of the picture at TMDB or the address of one in the media library, its width and height, what it
 * shows (the text for a screen reader), its kind, and the point that stands in the middle of the frame, from 0 to 1. A
 * subject stands best to the right of that point, because the words of the article lie on the left of a wide screen.
 *
 * The kinds: `film` is a still, `face` a portrait, and `other` a still of a film that somebody in the headline did not
 * make, such as the first film of a remake. That one never stands for the story of a person.
 *
 * inc/journal-stories.php reads this file when it builds the stories. After a change here, raise LUNARA_STORIES_FORMAT.
 * A picture that an editor gives an article goes before the one here.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	104217 => array( '/pH48ud3tctXLXSPWJvlYNtuvzDf.jpg', 2700, 1519, 'Unforgiven', 'film', array( .63, .42 ) ), // Clint Eastwood Never Said Action
	104218 => array( '/klLDpdGCylrM9TZCP5QYhlFBBG3.jpg', 1696, 954, 'Juror #2', 'film', array( .5, .3 ) ), // The Last Thing Clint Eastwood Showed Us Was a Door
	104219 => array( '/5q77OZuCwwAefSLY1dAY11IbwjT.jpg', 1936, 1089, 'A Fistful of Dollars', 'film', array( .51, .45 ) ), // Clint Eastwood Went to Italy and Took Notes
	104216 => array( '/iX6RRLDwbvwHouUfJL6YqK6QEQQ.jpg', 1920, 1080, 'The Outlaw Josey Wales', 'film', array( .48, .3 ) ), // Clint Eastwood Spent Fifty Years Prosecuting Clint Eastwood
	103543 => array( '/aiWVZCrH0EuLYXL67jQ7KNOyk4W.jpg', 1920, 1080, 'Chinatown', 'film', array( .42, .3 ) ), // Casablanca and Chinatown Now Share a Landlord
	103433 => array( '/8A20APAI0ePz0L1uEdY450DCGqT.jpg', 3840, 2160, 'Nosferatu', 'film', array( .78, .35 ) ), // Of Course Robert Eggers Isn’t Modernizing Shakespeare
	101951 => array( '/zaPzgyxua4ieJUKYR1WSX6f5VMQ.jpg', 3840, 2160, 'The Matrix', 'film', array( .52, .6 ) ), // Warner Bros. Wants The Matrix. Lilly Wachowski Holds the Plug.
	101571 => array( '/9MW5DR7ttNgGz4EDbvQmMmFajzj.jpg', 3724, 2092, 'Avengers: Doomsday', 'film', array( .38, .36 ) ), // The New Doomsday Trailer Still Won’t Show the Face. That’s the Whole Play.
	100189 => array( '/nQL3ixhaEtk4D94A521ZLEvffRq.jpg', 2247, 1264, 'Manhunter', 'film', array( .58, .47 ) ), // The Manhunter Final Cut Problem Is Really a Director’s Cut Problem
	99912 => array( '/ytrG3jjZBXMhHK9oowezQzGRZT7.jpg', 2812, 1579, 'Resident Evil', 'film', array( .42, .45 ) ), // Cregger’s Resident Evil Comes In Lean — and That’s the Most Encouraging Thing About It
	33372 => array( 'https://lunarafilm.com/wp-content/uploads/2026/06/MCDSUPE_WB074.jpg', 1920, 1081, 'Supergirl', 'film', array( .49, .36 ) ), // The Supergirl Reactions Are Doing a Very Specific Dance
	32663 => array( '/cQ1JvFBIYkIA7V55iESmGcj1Ymq.jpg', 1842, 1036, 'Challengers', 'film', array( .5, .45 ) ), // Justin Kuritzkes Writing Spider-Man Is the Most Interesting Blockbuster Hire in Years
	32654 => array( '/c93O61cev7RJwncPdIu4mPI50QF.jpg', 1920, 1080, 'Hugo', 'film', array( .47, .45 ) ), // Martin Scorsese Advising an AI Company Is Exactly the Fight You Think It Is
	32617 => array( '/x0GzImMVPNACnMxut9DAThH6xo4.jpg', 1440, 810, 'Top Hat', 'film', array( .46, .35 ) ), // The Fred Astaire Biopic Nobody Asked For — Except Maybe Tom Holland
	32612 => array( '/6zZzdio53HX3AJbJIt8PkS52sbX.jpg', 2360, 1328, 'Teenage Sex and Death at Camp Miasma', 'film', array( .5, .45 ) ), // Jane Schoenbrun Gets the MUBI Fest Spotlight, and Chicago Gets Lucky
	32611 => array( 'https://lunarafilm.com/wp-content/uploads/2026/07/first-trailer-adam-wingards-onslaught.jpg', 1800, 1200, 'Onslaught', 'film', array( .5, .36 ) ), // Adam Wingard’s A24 Detour Feels Like the Correction His Career Needed
	32315 => array( '/9nWfZw5tT9HnhuZpoydkJiP2MkG.jpg', 1280, 720, 'The Mandalorian and Grogu', 'film', array( .5, .35 ) ), // The Mandalorian Number Tells the Real Disney Story
	32314 => array( '/ceRlNhwGDb15vIjRVtthbWnTy2h.jpg', 2703, 1520, 'Mother Mary', 'film', array( .57, .25 ) ), // Anne Hathaway Saying “This Is Really Bad” Is the Most Interesting Thing About Mother Mary
	32313 => array( '/xwfRSdkDe4R1dxGFVnV5F0dco9B.jpg', 1849, 1040, 'A Different Man', 'film', array( .56, .42 ) ), // Sebastian Stan Is Having the Best Week in Cannes
	32303 => array( '/wHbZr627WHFPMpfskRwX6NBgjxv.jpg', 2900, 1631, 'Shrek 5', 'film', array( .37, .4 ) ), // Lunara Film Journal — May 24, 2026
	32300 => array( '/pYgj8e2Y6RufnSyOA6OnzmxFXxZ.jpg', 1706, 960, 'Midsommar', 'film', array( .5, .5 ) ), // The Midnight Library Is Cannes Market Catnip, and Everyone Knows It
	32299 => array( '/40CATdVXthW3rHFM8JkoCz7uh88.jpg', 1564, 879, 'All of a Sudden', 'film', array( .39, .55 ) ), // Cannes Jury Ices American Films, and the Oscar Tea Leaves Get Harder to Read
	32298 => array( '/vlbTPrt664RAIeMYtgnqCYQPfgR.jpg', 3840, 2160, 'Dream Scenario', 'film', array( .37, .4 ) ), // Nicolas Cage and the Directors Who Never Call Back
	32293 => array( '/oZp8CLwvRXgBAYGhn8P0pKOD4Ho.jpg', 3840, 2160, 'Force Majeure', 'film', array( .55, .5 ) ), // Östlund Is Still Shooting and That Should Worry Everyone
	32292 => array( '/mV2qJGp6hb9ujqquJ8xVwcwKLTu.jpg', 1920, 1080, 'Fjord', 'film', array( .48, .31 ) ), // Mungiu Gets His Second Palme, and Neon’s Streak Stops Being a Fluke
	32289 => array( '/t8yyiodZ2z1bVyK9kCv6DFiHVX.jpg', 1920, 1080, 'The Unknown', 'film', array( .5, .5 ) ), // Arthur Harari Finally Gets His Cannes Competition Slot, and It’s a Body-Swap Movie
	32288 => array( '/92uzbmS3aiWDUQ9sYEG9UEhzDYX.jpg', 1424, 801, 'Roma Elastica', 'film', array( .24, .15 ) ), // Bertrand Mandico Got Marion Cotillard and Noémie Merlant Into the Same Frame
	32287 => array( '/tW0ZxAcvLNZiSvHnBS2lpNOGB2S.jpg', 3840, 2160, 'Coward', 'film', array( .49, .37 ) ), // MUBI Keeps Building Its Dhont Bet
	32282 => array( '/diOZbaDnB2CIilwd0527AB1qMvW.jpg', 3200, 1800, 'Obsession', 'film', array( .5, .45 ) ), // Obsession Is About to Join a Club With Three Members
	32281 => array( '/nKhhtDb822lU6nLqxWbIot6AXzZ.jpg', 1377, 775, 'Fatherland', 'film', array( .54, .28 ) ), // Cannes Is Leaking, and the Palme d’Or Race Already Feels Decided
	32277 => array( '/7RkG6nB9gpux09DQ6rbkd4FWbCR.jpg', 3840, 2160, 'Clarissa', 'film', array( .28, .26 ) ), // The Esiri Brothers’ Woolf Adaptation Already Has the Right Instinct
	32276 => array( '/cQ5NgUZxSpPzYeonRTstoMUUopM.jpg', 2815, 1583, 'Maniac Cop', 'other', array( .54, .57 ) ), // Nicolas Winding Refn Found the Perfect Partner for Maniac Cop
	32275 => array( '/yKLWWTHVY9PIp3qNJzSSS0HvHmg.jpg', 1421, 800, 'Heat', 'film', array( .4, .35 ) ), // Michael Mann Is Treating Heat 2 Like a War Campaign
	32271 => array( '/hb85dF0aoy8RwBLBemwR2QlVm0L.jpg', 2217, 1247, 'After the Hunt', 'film', array( .24, .37 ) ), // Julia Roberts, Sony, and the Novel-You-Haven’t-Read-Yet Pipeline
	32270 => array( '/2UvfguQJSNpQM2018JW28Al6qxY.jpg', 2220, 1249, 'Is God Is', 'other', array( .5, .4 ) ), // Aleshea Harris Doesn’t Owe Tarantino a Thing
	32269 => array( '/w6DjFvXTXbSlG8pfGcqjBTjrSWc.jpg', 3100, 1744, 'Dune: Part Three', 'film', array( .47, .45 ) ), // Zendaya’s Schedule Sounds Brutal, and That’s the Point of the Interview
	32268 => array( '/ckFYFEIgqGF1u5mDMevwFqSyuSO.jpg', 3840, 2160, 'Everytime', 'film', array( .37, .5 ) ), // Sandra Wollner Wins Un Certain Regard, and the Jury Actually Got It Right
	32263 => array( '/r5DT5CeXWb9iktq8kIRE8PB5ygX.jpg', 3840, 2160, 'Edge of Tomorrow', 'film', array( .51, .39 ) ), // Doug Liman’s Bitcoin Is Begging Someone to Sue It
	32262 => array( '/6fveSIgvCWsikGXOoJCmbaz2VFh.jpg', 3840, 2160, 'The Black Ball', 'film', array( .62, .62 ) ), // A Cannes Bidding War Tells You More About the Buyers Than the Film
	32261 => array( '/n2flxJcn1xWDPpVbJesMdePJF2.jpg', 2241, 1262, 'Casino Royale', 'other', array( .52, .27 ) ), // Steven Knight Has Been Talking to Spies for Ten Months and Bond Still Doesn’t Have a Star
	32257 => array( '/o57I2Z3OSYDGElMmyAxR3dH75eE.jpg', 2623, 1475, 'Day Drinker', 'film', array( .4, .45 ) ), // Johnny Depp Gets a Release Date and a Very Quiet Vote of Confidence
	32256 => array( '/fyjO8T7JazdQHD3x3vmfzreH4rc.jpg', 1920, 1080, 'Sheep in the Box', 'film', array( .56, .35 ) ), // Koreeda in Competition with a Robot-Son Drama Feels Exactly Right
	32255 => array( '/kkkQO7IgAjWKN7rypct24tv324d.jpg', 1451, 816, 'The Bourne Identity', 'film', array( .43, .37 ) ), // Doug Liman’s Bitcoin Sounds Like a Dare He’s Making to Himself
	32254 => array( '/b57CoaxK23aw4mIYOTyBfdNxiNr.jpg', 3840, 2160, 'I Love Boosters', 'film', array( .5, .3 ) ), // Boots Riley Shouldn’t Have to Beg for Screens
	32253 => array( '/tqEUHCfpbPaLa2KOUKHrJFDXgo4.jpg', 3053, 1716, 'Sacrifice', 'film', array( .5, .5 ) ), // Netflix Bought Sacrifice Because Nobody Else Would
	32246 => array( '/3uHHttfzm7Re2GoEFL8XGpntgxM.jpg', 1296, 730, 'Rehearsals for a Revolution', 'film', array( .74, .33 ) ), // Pegah Ahangarani’s Iran Doc Wins the L’Oeil d’Or and Earns It
	32245 => array( '/kejeOqF8HC8GoGaJk6FZsjJi5iv.jpg', 3840, 2160, 'The Black Ball', 'film', array( .52, .42 ) ), // La Bola Negra Gets the Full Cannes Coronation Treatment
	32244 => array( '/zSe5697hNGKOpWmWA3Fuz0GjZ9u.jpg', 2859, 1608, 'The Mandalorian and Grogu', 'film', array( .52, .5 ) ), // The Mandalorian Is Already Limping Before the Weekend Even Starts
	32236 => array( '/nxnAFiNGgwKEqgnp8ax6hNpROZu.jpg', 2840, 1598, 'Masters of the Universe', 'film', array( .58, .3 ) ), // Lunara Film Journal — May 22, 2026
	32233 => array( '/lmWPygcmNSrkYzvTJGIbsTk4Y4k.jpg', 1285, 723, 'Mother Mary', 'film', array( .58, .29 ) ), // Anne Hathaway Almost Walking Off Mother Mary Is the Best Press the Film Could Get
	32232 => array( '/3Mc5kTtn4fPyjpFV1bXKqAnEqGd.jpg', 3520, 1980, 'Coward', 'film', array( .37, .4 ) ), // Lukas Dhont Gets His Cannes Coronation with Coward
	32231 => array( '/nNp9aJONt8EmgqRZDFj7G3KHYOe.jpg', 3000, 1688, 'The Resurrection of the Christ: Part One', 'film', array( .5, .45 ) ), // Mel Gibson Delays The Resurrection of the Christ to 2028 and Recasts Jesus
	32230 => array( '/pZWNj1i052nLbtC3gU4qKrPVsAL.jpg', 1280, 720, 'Heat', 'film', array( .6, .28 ) ), // Michael Mann’s Heat 2 Keeps Assembling — and the Stakes Keep Climbing
	32224 => array( '/1utykZVa70c8mL74EAyXFYpC9Rz.jpg', 2384, 1341, 'Day Drinker', 'film', array( .58, .27 ) ), // Lionsgate Bets March 2027 on Johnny Depp and Vibes
	32223 => array( '/hpnYP5QX6bpGLklwlHtLLB0cVGk.jpg', 2041, 1148, 'I\'m Still Here', 'other', array( .47, .5 ) ), // The Bolloré Letter Crosses Borders, and That’s When It Gets Real
	32222 => array( '/eQfsww1brf0BQfhxegtZ8zgHrVz.jpg', 3586, 2017, 'The Brutalist', 'film', array( .45, .45 ) ), // Brady Corbet Keeps Stacking His Cast Like He’s Daring the Budget to Flinch
	32221 => array( '/wZipVlk9DkoqvSPiFggnrhhvdQn.jpg', 3840, 2160, 'The Black Ball', 'film', array( .51, .67 ) ), // The Black Ball Hype Has a Familiar, Suspicious Shape
	32220 => array( '/kzYJiweKMuMmFXdEbUzU8noLw5Z.jpg', 1920, 1080, 'La Gradiva', 'film', array( .83, .4 ) ), // La Gradiva Wins Critics’ Week and Exposes Cannes’ Sidebar Problem
	32219 => array( '/kGCOfQpITTI0rKzrVMRGOFteszf.jpg', 1920, 1080, 'The Odyssey', 'film', array( .25, .45 ) ), // Nolan Gets Three Hours for Homer and Nobody Should Be Surprised
	32211 => array( '/zpaXBJAepYXWzv6PWLJ4X52dy3m.jpg', 1920, 1080, 'Earth, Wind & Fire', 'film', array( .37, .4 ) ), // Questlove’s Earth, Wind & Fire Doc Has the Obamas and HBO Behind It — But Does It Need Them?
	32210 => array( '/pT0Tc4ApCRdJILiU4JeGgba2DEk.jpg', 1280, 720, 'Vox Lux', 'film', array( .5, .6 ) ), // Brady Corbet’s Next Film Is Already Building Its Cast Like a Dare
	32209 => array( '/lO1Xggw8ysIRBzMiSW1aiTkYl7h.jpg', 1280, 720, 'Victorian Psycho', 'film', array( .56, .35 ) ), // Maika Monroe Found Her Lane and Victorian Psycho Floors the Gas
	32208 => array( '/xN2ageAqLE0TaSCAWkUaARVJIZQ.jpg', 1625, 914, 'Monkey Man', 'film', array( .38, .28 ) ), // Dev Patel’s The Peasant Is A24’s Biggest Bet on a Body
	32207 => array( '/vfxDfXlu4Oe6CuGYALtURZvBJ7c.jpg', 3840, 2160, 'Resident Evil', 'film', array( .51, .27 ) ), // Zach Cregger Is Betting First-Person Can Work Outside a Console
	32200 => array( '/qSr0rMXInJHtSjUcoS6tfOnGyF3.jpg', 2526, 1421, 'Cold War', 'film', array( .53, .3 ) ), // Ewa Puszczyńska’s Filmography Is the Argument for the Producer-as-Auteur
	32199 => array( '/qVQjiJahBoupu9hQAsIe8phKlL8.jpg', 1920, 1080, 'Bohemian Rhapsody', 'film', array( .44, .38 ) ), // Rami Malek’s Honesty About The Man I Love Is More Revealing Than He Probably Intended
	32198 => array( '/g1xm39ES1hoGrOKjGJ6LRfItTXi.jpg', 1280, 720, 'Victorian Psycho', 'film', array( .66, .45 ) ), // Maika Monroe Keeps Picking the Right Rooms to Walk Into
	32194 => array( '/haw9CNlQrRFlBOJdogW0LDZHWrj.jpg', 1920, 1080, 'The Master', 'film', array( .5, .5 ) ), // Joaquin Phoenix May Be Directing a Movie, and the Silence Around It Is the Story
	32193 => array( '/vdHfwJ6OE9GRbC4kWQamjwm9K22.jpg', 1316, 740, 'Moonlight', 'other', array( .65, .43 ) ), // Nia DaCosta and Mahershala Ali Is the Pairing That Deserves More Oxygen
	32192 => array( '/yTEzxGgyI7s65Zfv7x7o8Zbiojr.jpg', 3616, 2034, 'The Godfather', 'film', array( .45, .5 ) ), // Paramount Is Making Another Godfather and Coppola Won’t Be Involved, Which Tells You Everything
	32191 => array( '/vEbf4c5Sx7eIPu6AHxtyD7UVTdz.jpg', 3840, 2160, 'The Man I Love', 'film', array( .5, .4 ) ), // Rami Malek, Ira Sachs, and the Performance That Might Rewrite a Career
	32186 => array( '/wpGk6BaRatXCwQ5wNXD99OCpnl3.jpg', 1800, 1013, 'Passages', 'other', array( .68, .19 ) ), // Ira Sachs Gets His Cannes Moment, and Rami Malek Gets a New Career
	32185 => array( '/epVMXf10WqFkONzKR8V76Ypj5Y3.jpg', 2841, 1598, 'Star Wars: The Last Jedi', 'other', array( .64, .5 ) ), // Lindelof’s Dead Star Wars Movie Sounds Like the One They Should Have Made
	32182 => array( '/3rLEjEN2stLxON2x6ZhFoRqoOG9.jpg', 3840, 2160, 'Everything Everywhere All at Once', 'film', array( .49, .27 ) ), // Is the Daniels’ Blank Check a Liberation or a Trap?
	32181 => array( '/yBi6rMylnk0Ss4CfTVclV0thJPZ.jpg', 3812, 2144, 'Nebraska', 'film', array( .77, .46 ) ), // Bruce Dern Gets Six Minutes of Standing and a Daughter Who Flew In From White Lotus
	32180 => array( '/eP8q3oLdPzuH6qO3xXpzZQULWO9.jpg', 1422, 800, '13 Hours: The Secret Soldiers of Benghazi', 'film', array( .57, .25 ) ), // Michael Bay and a Real Military Rescue Is Exactly the Film You Think It Is
	32179 => array( '/nAUpDd7iGfESDomaeAWKeNABw4I.jpg', 2432, 1368, 'Everything Everywhere All at Once', 'other', array( .55, .45 ) ), // The Daniels Want $150 Million and Matt Damon to Do Whatever This Is
	32178 => array( '/aUlGcPzDdtXYf6f1Ulmq8tbkK3G.jpg', 1846, 1038, 'The Worst Person in the World', 'film', array( .5, .4 ) ), // Renate Reinsve and Mia Hansen-Løve Is the Pairing Nobody Called but Everybody Should Want
	32177 => array( '/i41m2x88wpACCDh9WpsPd6tDR6B.jpg', 3840, 2160, 'The Further Mis-Adventures of Cliff Booth', 'film', array( .55, .5 ) ), // Fincher Gets the Thanksgiving Slot Because Netflix Finally Learned the Room
	32169 => array( '/zyZIrwq8X5NvSA0fI2pqvBmtZoS.jpg', 3840, 2160, 'Propeller One-Way Night Coach', 'film', array( .47, .4 ) ), // John Travolta Directing Himself at 72 Is Either a Victory Lap or a Vanity Reel
	32168 => array( '/zzTuJFKS5jSoZ2PvzVwFnR0yHsn.jpg', 3840, 2160, 'The Worst Person in the World', 'film', array( .58, .4 ) ), // Renate Reinsve as Mary Wollstonecraft Feels Like Mia Hansen-Løve’s Sharpest Instinct Yet
	32167 => array( '/9HInonNO0agzykrck37hqFRqNz0.jpg', 1280, 720, 'Annette', 'other', array( .57, .33 ) ), // Leos Carax and Jenna Ortega Is the Strangest Pairing of the Year and I’m Completely In
	32166 => array( '/rrII8v7ExyX9KzyHopW6B9mfrOD.jpg', 1920, 1080, 'Digger', 'film', array( .52, .45 ) ), // Sandra Hüller Calling Digger the Best Thing She’s Ever Seen Is Either a Tell or a Trap
	32165 => array( '/82SKuJFo7PlUnlaTlPAQeza1MqJ.jpg', 3840, 2160, 'Backrooms', 'film', array( .58, .41 ) ), // A24’s Backrooms Is About to Prove Something the Studios Already Fear
	32158 => array( '/haTl6bnicCkkKQjBj18GDSwaDZr.jpg', 1849, 1040, 'A River Runs Through It', 'film', array( .62, .29 ) ), // A Location Manager Gets a Lifetime Achievement Award and Honestly, Good
	32157 => array( '/r28XLnas0SLebR9DqoHdT3MJq9y.jpg', 3840, 2160, 'Little Brother', 'film', array( .5, .4 ) ), // Matt Spicer Resurfaces After Eight Years and the Trailer Isn’t Helping
	32156 => array( '/n89fBjctFpUyg1ggXvng61pDKhn.jpg', 3200, 1800, 'Bitter Christmas', 'film', array( .5, .3 ) ), // Almodóvar at Cannes Is Doing What Almodóvar Does Best
	32151 => array( '/VSY6yZpkBOnFpKqNBdzQ1QEztY.jpg', 2658, 1494, 'Possible Love', 'film', array( .4, .35 ) ), // Venice 2026 Speculation Has Started Before Cannes 2026 Has Even Ended
	32150 => array( '/ynH1Po0eSs0YzzUUrfONZQJrLD0.jpg', 1761, 991, 'The Unknown', 'film', array( .51, .58 ) ), // Arthur Harari Made a Body Swap Film That Apparently Feels Like a Séance
	32149 => array( '/8ZpIZvmXfWL31tSbBCl0P0Ei9IX.jpg', 3469, 1951, 'Obsession', 'film', array( .49, .25 ) ), // Obsession Didn’t Just Overperform — It Embarrassed the Big Swing
	32148 => array( '/tifJ2lojgdZLOqVd6UZvN8vUTJ8.jpg', 1920, 1080, 'No Other Choice', 'film', array( .56, .5 ) ), // Park Chan-wook Sells His Western and Warner Bros. Gets to Pretend It’s Still in the Auteur Business
	32143 => array( '/hKclH9FzCjwOo1DV8ORoIUhsZfM.jpg', 1920, 1080, 'The Godfather Part III', 'film', array( .38, .47 ) ), // Andy Garcia Got His Nine Minutes in Cannes, but Diamond Still Has to Get Home
	32142 => array( '/At7d4IHmqNFJJ7jnhwAXdGOSlgj.jpg', 1920, 1080, 'Rick and Morty', 'film', array( .45, .4 ) ), // Warner Bros. Wants a Rick and Morty Movie, and the Quiet Part Is the Interesting Part
	32139 => array( '/xkXkllboofdlfhaRvJGSmykrH3q.jpg', 1742, 980, 'Pluribus', 'film', array( .34, .45 ) ), // Rhea Seehorn Keeps Picking Smart, and Running Could Be the Breakout
	32138 => array( '/t9yfP7VniTsHZH6ww7aAWPmznS9.jpg', 1920, 1080, 'A Single Man', 'film', array( .57, .23 ) ), // Julianne Moore in a Tom Ford Film Means Exactly What You Think It Means
	32137 => array( '/zOU9FbeyMxaT6Aj2sNZMffXLOcW.jpg', 1920, 1080, 'The Getaway', 'other', array( .87, .35 ) ), // Netflix Wants to Remake The Getaway, and Philip Barantini Is an Odd Fit
	32136 => array( '/dWzTM9VGD9a4nBbyMY8EyKKyJEc.jpg', 3840, 2160, 'Minotaur', 'film', array( .37, .4 ) ), // Zvyagintsev Returns, and the Temperature Is Exactly Where You’d Expect
	32135 => array( '/sI77IAasLwohY78SoR2AI56Ci4o.jpg', 1424, 799, 'Decision to Leave', 'film', array( .55, .52 ) ), // Park Chan-wook’s Western Just Became the Most Interesting Thing Warner Bros. Has Done in Years
	32120 => array( '/z7ptJiE8FKnKWaqWqvQRAz3fpu3.jpg', 3840, 2160, 'Conan the Barbarian', 'film', array( .37, .4 ) ), // Lunara Film Journal — May 19, 2026
	32116 => array( '/rD4Pas0y2ZC3mguJMCRChlNaVBq.jpg', 1920, 1080, 'The Mandalorian and Grogu', 'film', array( .54, .26 ) ), // When the Stunt Is the Story, the Movie Has Already Lost
	32115 => array( '/y3sU5eti9O5M2TbGl2yh95FcDHj.jpg', 1429, 804, 'The Mandalorian and Grogu', 'film', array( .55, .45 ) ), // Disney’s Mandalorian Problem Is Showing
	32112 => array( '/et28ORabj6bG32iSdSB3RUBsIX.jpg', 1920, 1080, 'The Unknown', 'film', array( .52, .43 ) ), // Arthur Harari’s Cannes Tightrope Walk
	32111 => array( '/xx9OLdWbXV7H5mu85s7hvzcqTgN.jpg', 3840, 2160, 'The Unknown', 'film', array( .37, .4 ) ), // Léa Seydoux Wants Final Cut on Her Own Body
	32110 => array( '/kHxjmfuAEMkfoumgxgPnLrZZC18.jpg', 3840, 2160, 'Her Private Hell', 'film', array( .58, .4 ) ), // Nicolas Winding Refn Keeps Making the Same Dare
	32105 => array( '/s8zz8o7WnoMVTJSrMA7puiVBRLi.jpg', 2844, 1600, 'Fjord', 'film', array( .37, .4 ) ), // Lunara Film Journal — May 18, 2026
	32100 => array( '/52gRjuZG7C612pDY1YvioE6wIPa.jpg', 2884, 1622, 'Edward Scissorhands', 'film', array( .45, .45 ) ), // Tim Burton at Cannes with Nothing to Show Is the Most Tim Burton Move Possible
	32099 => array( '/3WT2NU7qXuvA3umFG2iEAeKfj1u.jpg', 2560, 1440, 'Athena', 'film', array( .37, .4 ) ), // Romain Gavras Gets the Louvre Heist Before the Paint Dries
	32096 => array( '/jyhelA5T9OkB1vodmmDXYtFZFF8.jpg', 2844, 1600, 'Fjord', 'film', array( .54, .27 ) ), // Cristian Mungiu Might Have Made the Best Film at Cannes by Refusing to Pick a Side
	32095 => array( '/ioh5YxWxN5cXtWmuG9PitZfgKQw.jpg', 1300, 730, 'Taxi Driver', 'other', array( .6, .51 ) ), // Schrader vs. Travolta’s Palme d’Or Is the Realest Thing at Cannes
	32094 => array( '/616017kdAzqaSOIv8J0XSkOVOaN.jpg', 3200, 1800, 'Her Private Hell', 'film', array( .5, .3 ) ), // Nicolas Winding Refn Returns to Film by Going Deeper Into the Void
	32089 => array( '/k0IlEEJ8lF3SfVmD2VzY1pqJF1p.jpg', 3840, 2160, 'Son of Saul', 'film', array( .37, .4 ) ), // Lunara Film Journal — May 18, 2026
	32084 => array( '/99W1PoOluc0Si7Vkhu5KpO1G94I.jpg', 1280, 720, 'Black Swan', 'film', array( .6, .57 ) ), // Lunara Film Journal — May 18, 2026
	32080 => array( '/2RxFCDsy6dumZxRrsd2966HKXst.jpg', 3840, 2160, 'Hope', 'film', array( .37, .4 ) ), // Lunara Film Journal — May 18, 2026
	32076 => array( '/sEuG29UN64q1X8srWK5WS6MpRM4.jpg', 1280, 720, 'Mobile Suit Gundam Hathaway: The Sorcery of Nymph Circe', 'film', array( .48, .42 ) ), // Gundam Doesn’t Need Your Permission
	32075 => array( '/sRxRQaXCmG3nU8dWd3Qjn1BbQhD.jpg', 2732, 1535, 'France', 'film', array( .82, .17 ) ), // Canal+ Declares War on Its Own Industry
	32074 => array( '/bcoNyrCrVKN5oGftvyPQ6NzvqeY.jpg', 3840, 2160, 'Hope', 'film', array( .57, .38 ) ), // Na Hong-jin Returns to Cannes, and That’s the Whole Story
	32070 => array( '/inZGMS7lpouwhJEcqtbnXV0hdfD.jpg', 3840, 2160, 'The Brutalist', 'film', array( .59, .34 ) ), // Lunara Film Journal — May 17, 2026
	32067 => array( '/hsuq45eZmrkWc2WNSM7HqOy1K3h.jpg', 3640, 2048, 'Russian Doll', 'film', array( .66, .21 ) ), // Natasha Lyonne Started a Studio and Named It Like a Grad School Thesis
	32066 => array( '/cgPBweZVt7mNx5NKpixmNvi3jkS.jpg', 3840, 2160, 'The Beloved', 'film', array( .91, .17 ) ), // Bardem at Cannes, Saying the Quiet Part at Full Volume
	32065 => array( '/dUUTC8NfEZYdpKhZH08AJ2M5elW.jpg', 1920, 1080, 'Skyfall', 'film', array( .42, .5 ) ), // The James Bond Audition Leak Is the Audition
	32064 => array( '/zaF7svm9rA4vnZNFdQWlE2OE2gD.jpg', 2085, 1173, 'The Fast and the Furious', 'film', array( .6, .33 ) ), // Vin Diesel Wrote a Cannes Op-Ed and It’s Exactly What You Think
	32058 => array( '/urnjWgyzMA6vz7irUqzfNqgqdMU.jpg', 3840, 2160, 'Trouble Every Day', 'film', array( .38, .45 ) ), // Lunara Film Journal — May 17, 2026
	32056 => array( '/5h4KorxBTdTs063SLGHzbpuegZG.jpg', 3840, 2160, 'The Beloved', 'film', array( .67, .41 ) ), // Sorogoyen Finally Gets His Cannes Competition Slot, and Bardem Sounds Like the Reason
	32055 => array( '/1cdswzLAHX4ocsEZC9qeHRiAhYt.jpg', 2811, 1580, 'Paper Tiger', 'film', array( .52, .41 ) ), // James Gray’s Stubbornness Is the Point
	32050 => array( '/uZtF2h8N7lr5nXxTCiwuJp9HiOQ.jpg', 3840, 2160, 'Minotaur', 'film', array( .5, .42 ) ), // Zvyagintsev Remaking Chabrol Is the Most Interesting Source-Material Choice at Cannes
	32049 => array( '/77TmEoda7jAnniKfbxCBxQL3gjP.jpg', 3840, 2160, 'Sheep in the Box', 'film', array( .48, .27 ) ), // Kore-eda’s Cannes Entry Got Three Minutes of Applause, and That’s Not the Compliment It Sounds Like
	32048 => array( '/jC2q4rRXoXsuiwIXq2qhgLk792x.jpg', 2048, 1152, 'There Will Be Blood', 'film', array( .52, .3 ) ), // NYFF Rejected There Will Be Blood, Which Tells You Everything About Festival Logic
	32047 => array( '/6lpIaQr7HYXQFLB4BZzbLQs41lM.jpg', 1344, 756, 'Manchester by the Sea', 'film', array( .49, .35 ) ), // Kenneth Lonergan Returns, and the Cast Alone Is a Statement
	32042 => array( '/i3TeUdIJLiIkRLI5oYngOPuuQ9z.jpg', 3676, 2068, 'Michael', 'film', array( .6, .3 ) ), // Lunara Film Journal — May 16, 2026
	32022 => array( '/r8lC6md01QSW1erAtCQ6kIMkKJZ.jpg', 1920, 1080, 'Sheep in the Box', 'film', array( .45, .33 ) ), // Koreeda Keeps Finding New Ways to Ask the Same Beautiful Question
	31941 => array( '/MrcrBJVmjledZEDkagLTFcG0tR.jpg', 1423, 800, 'The Dark Knight', 'film', array( .51, .43 ) ), // Aaron Eckhart Shooting Another Roel Reiné Action Movie in Bulgaria, Which Is Exactly What You’d Expect
	31939 => array( '/a19NBwuPIJeNfyWV84x50cvpsN4.jpg', 2290, 1288, 'First Blood', 'other', array( .46, .3 ) ), // James Franco Joins Rambo Prequel, Which Answers Exactly Nothing About Whether This Was a Good Idea
	31938 => array( '/sU3RFSrwPjFtObE9XGDyV8fZMCk.jpg', 3840, 2160, 'The Brutalist', 'other', array( .57, .43 ) ), // Brady Corbet Is Making a Four-Hour X-Rated Western and Cast Michael Fassbender, Which Feels Correct
	31937 => array( '/vcqmYTsI4LNRlHLvZpybp1Ym8W4.jpg', 2860, 1608, 'Club Kid', 'film', array( .6, .42 ) ), // Jordan Firstman Delivers the Cannes Surprise No One Saw Coming
	31883 => array( '/mjHpeEzOY1d3RO2TAzB8lyx9blG.jpg', 1404, 790, 'Gentle Monster', 'film', array( .72, .26 ) ), // Marie Kreutzer’s Gentle Monster Is Haunted by a Scandal That Has Nothing to Do With the Film
	31882 => array( '/8qPib09oR8HTrmWfdBT7rawisrF.jpg', 2844, 1600, 'Sonic the Hedgehog 4', 'film', array( .37, .4 ) ), // SONIC 4 FORTHCOMING
	31881 => array( '/5tb8XG7VtcATcbPduoixeL8mTiV.jpg', 3840, 2160, 'Obsession', 'film', array( .54, .3 ) ), // The Nightmare of Possession: How Curry Barker’s Obsession Subverts the “Hopeless Romantic”
	31880 => array( '/l6bZIyl0ULrHskvru2pov6ZPXj.jpg', 3840, 2160, 'Propeller One-Way Night Coach', 'film', array( .42, .42 ) ), // Travolta’s 61-Minute Cannes Disaster Is the Best Thing That Could Happen to Him
	31873 => array( '/ag75hOjLTSHyFmKbWByzSZfKW1o.jpg', 1280, 720, 'The Talented Mr. Ripley', 'other', array( .36, .31 ) ), // Jude Law as Putin in The Wizard of the Kremlin Feels Like Stunt Casting Until You Remember Olivier Assayas Directed It
	31872 => array( '/x3juVjMMuWqEJYe71avkOkjWufm.jpg', 2822, 1587, 'Obsession', 'film', array( .6, .39 ) ), // Obsession Opens to $15M and a 79 Metacritic, Which Means It Is Already Being Underestimated
	31871 => array( '/xrWkaiEkXKE6OcY9KEuVwOYtaKq.jpg', 1616, 909, 'All of a Sudden', 'film', array( .5, .45 ) ), // Hamaguchi’s All of a Sudden Tests How Much Running Time Trust Can Buy
	31870 => array( '/MTKRsyB0DXhlbmJ6jQEUgjoIJK.jpg', 1920, 1080, 'Magic', 'other', array( .37, .4 ) ), // Sam Raimi Returns to Malevolent Object Horror With Magic Remake
	31862 => array( '/fCFUdpst5Zs72Ppjakhro0Tvc13.jpg', 3691, 2076, 'The Comeback King', 'film', array( .5, .4 ) ), // Judd Apatow Assembles the Comedian Murderer’s Row for The Comeback King, Which Means the Script Is Either Great or Nonexistent
	31861 => array( '/s7NKgiFNr4QM6mUwuFggMPKx8wj.jpg', 1920, 1080, 'Saturday Night Fever', 'film', array( .5, .35 ) ), // Cannes Gives John Travolta an Honorary Palme d’Or for Showing Up With a Directorial Debut, Because That’s What Cannes Does Now
	31860 => array( '/9fYN8Ounp8zwh8KueVfFHu6Wmqn.jpg', 3840, 2160, 'Mickey 17', 'film', array( .56, .24 ) ), // Bong Joon-ho Takes Full Blame for Mickey 17, Which Is Either Honesty or Damage Control
	31859 => array( '/mWWzQe0yO13iL0bCFFPoaA0tCJv.jpg', 1721, 968, 'Alita: Battle Angel', 'film', array( .55, .35 ) ), // Cameron and Rodriguez Planning a 17-Day Shoot Because One of Them Forgot What Year It Is
	31858 => array( '/2pV8tVvlUi5Esk585OOz4D3IrP2.jpg', 1425, 801, 'Remain', 'film', array( .47, .46 ) ), // Shyamalan Brings Back James Newton Howard for Remain, Because the Film Already Sounds Like It Needs It
	31849 => array( '/cD9s5W1xFVIJPaUy3We1NJuMCkC.jpg', 3464, 1948, 'First Blood', 'other', array( .57, .38 ) ), // Lunara Film Journal — May 15, 2026
	31847 => array( '/dCPIIiK1zofLSsFm6kSRDlweu5e.jpg', 2900, 1631, 'The Fast and the Furious', 'film', array( .72, .26 ) ), // Jordana Brewster Wants Fast Forever to Shoot in Los Angeles, Which Would Be the Point
	31846 => array( '/2wW15ZefdMEt1xlyKS5n6hQNNh6.jpg', 1920, 1080, 'A Separation', 'film', array( .47, .3 ) ), // Asghar Farhadi Is in Competition at Cannes Again, Working in France While Iran Burns
	31845 => array( '/bh5GLd9HMyYczze4r5XXRwC6N4c.jpg', 2859, 1608, 'The Mandalorian and Grogu', 'film', array( .47, .43 ) ), // Disney Pulls Press Screenings for The Mandalorian and Grogu, Which Is Either Confidence or Fear
	31844 => array( '/65NV1HjVAfYTD2692pYmMslnVs.jpg', 1849, 1040, '127 Hours', 'film', array( .81, .4 ) ), // James Franco Says He Has a Big Studio Role Coming. The Studio Has Not Said Anything.
	31829 => array( '/8VMyk8qcOhEwAzAtIjx0WoQmBZg.jpg', 3350, 1885, 'The Lord of the Rings: The Fellowship of the Ring', 'film', array( .76, .18 ) ), // Stephen Colbert Pitched Himself to Write a Lord of the Rings Movie, and Peter Jackson Said Yes
	31828 => array( '/1K7jIv3vy6dIXwo0CQNwokLeJc5.jpg', 2560, 1440, 'The Batman', 'other', array( .47, .5 ) ), // Brian Tyree Henry and Sebastian Stan Join The Batman: Part II, and Matt Reeves Keeps Building the Bench
	31820 => array( '/AiZF9poqlYoVu4T7f7ADzJe4H9W.jpg', 3840, 2160, 'Parallel Tales', 'film', array( .42, .4 ) ), // If Farhadi’s Cannes reception is this split, does that say more about the film or about how festivals decide what deserves protection?
	31819 => array( '/1aYYijEFNpIzflAGlovna6idTfM.jpg', 2960, 1665, 'Casablanca', 'film', array( .72, .37 ) ), // WBD Staffers Toast the Upfronts While Another Merger Looms Over the Company
	31818 => array( '/1jnEcATT0fP45Qi7XBGwJsKdNKf.jpg', 3840, 2160, 'Avatar: Fire and Ash', 'film', array( .58, .42 ) ), // James Cameron Warns That Future Avatar Films Must Cost Less, Which Means They Probably Will Not Happen
	31817 => array( '/ugZTMgekytMfXVtJs4BqEl8d09V.jpg', 1920, 1079, 'Fatherland', 'film', array( .5, .5 ) ), // Pawel Pawlikowski’s Fatherland Looks Perfect and Feels Slight
	31816 => array( '/ilRyazdMJwN05exqhwK4tMKBYZs.jpg', 2047, 1151, 'Blade Runner 2049', 'film', array( .42, .55 ) ), // Denis Villeneuve’s Bond Search Begins, and It Already Feels Like Damage Control
	31815 => array( '/wrG2aLBOOZ98EeLO7Y1iH3131XF.jpg', 3840, 2160, 'Parallel Tales', 'film', array( .5, .4 ) ), // Asghar Farhadi’s Parallel Tales Divides Cannes Into Wildly Incompatible Realities
	31793 => array( '/thnjGLTxE9n6Zl9212NnRqHex3M.jpg', 1920, 1080, 'Scream VI', 'other', array( .52, .36 ) ), // Mishka Begins Production on Debut Feature My Boyfriend Is A Demon
	31792 => array( '/y1JMqbxHEa95Jg67bgm0F9A35SM.jpg', 1920, 1080, 'Butterfly Jam', 'film', array( .42, .5 ) ), // Riley Keough and Barry Keoghan Team for Kantemir Balagov’s Butterfly Jam
	31791 => array( '/xYy4duIFluNci1fBH8mYBp5lxRG.jpg', 1320, 742, 'Fatherland', 'film', array( .44, .31 ) ), // Pawel Pawlikowski’s Fatherland Gets Six-Minute Standing Ovation at Cannes
	31790 => array( '/q1QKOzNR6uf0euCYh42ivxXuKHr.jpg', 2240, 1260, 'Ali', 'other', array( .86, .4 ) ), // Will Smith and David Gordon Green Team for Supermax, Skipping Theaters for Streaming
	31789 => array( '/5SzONvvmpmvyQhmeHpq2zO7kVmr.jpg', 1423, 800, 'The Lord of the Rings: The Return of the King', 'film', array( .6, .4 ) ), // Peter Jackson Says The Hunt for Gollum Was Inspired by Joker
	31781 => array( '/1LYWnmr5K3Hs3XEZ323bY0dBZsK.jpg', 2560, 1440, 'Summer of Soul', 'film', array( .4, .35 ) ), // BlackStar Film Festival Rebrands Ahead of 15th Anniversary
	31780 => array( '/ve7YsCODyQ7uyF0HcaAe4HzDTZ9.jpg', 1424, 801, 'The Insider', 'film', array( .45, .3 ) ), // UK Film Industry Launches Independent Complaints Body
	31779 => array( '/sGYqpLXCpqM0ryI5GX3MQVhKBiI.jpg', 1920, 1080, 'No Country for Old Men', 'other', array( .5, .45 ) ), // Residente Makes Feature Debut With Star-Packed Porto Rico
	31778 => array( '/iWA9K0HeguLk0Ku4h36UJdnm0ic.jpg', 1920, 1080, 'Independence Day', 'film', array( .66, .08 ) ), // Will Smith Returns in $70M Amazon Action Package
	31777 => array( '/jXm6DgGYlfASuc0b2SvwR25ZiXR.jpg', 1920, 1080, 'Last Summer', 'film', array( .5, .43 ) ), // Catherine Breillat Adapts Simenon
	31770 => array( '/xs7b0OWJ9EzF0pQIzK9sL9EVK4E.jpg', 3840, 2160, 'Triangle of Sadness', 'film', array( .5, .35 ) ), // Final question: If Östlund’s documentary about chasing a third Palme is as self-aware as his fiction, does that make it more or less unbearable than just making the movie and ke…
	31769 => array( '/hmoNULa9OEIM5pCzXr1XnuTVgUT.jpg', 1280, 720, 'Until the End of the World', 'film', array( .42, .4 ) ), // A Spanish-Language Thriller Is Getting a Mexico Release in July, Which Only Matters If You Are in Mexico in July
	31768 => array( '/6FHAjDXgStAA1DVRB85nK6EDEjm.jpg', 3840, 2160, 'The Beach Boys', 'film', array( .47, .5 ) ), // A Beach Boys Documentary Is Focusing on “Sloop John B,” Which Seems Like the Least Interesting Song on Pet Sounds
	31767 => array( '/8TFN4lYaLv3ZODmeznH9sldHYrq.jpg', 1920, 1080, 'The Fast and the Furious', 'film', array( .36, .5 ) ), // Cannes Rolled Out The Fast and the Furious for Its 25th Anniversary, and the Dissonance Is the Point
	31766 => array( '/kkSOj2Oi55bzUeWTmwvXKa4Gi4z.jpg', 1849, 1040, 'Sin City', 'film', array( .66, .27 ) ), // Robert Rodriguez Is Making Another Thriller in Austin, and the Ecosystem Never Blinks
	31765 => array( '/lPpSr2DJDpepSY3XrWEd56KSX5E.jpg', 1920, 1080, 'The Square', 'film', array( .14, .54 ) ), // Ruben Östlund Made a Documentary About Going for a Third Palme d’Or, Which Is Either Genius or Unbearable
	31759 => array( '/a3fANPhuqDDwEQ4L3crpGzDqLTU.jpg', 1380, 776, 'The Rip', 'film', array( .54, .45 ) ), // Lunara Film Journal — May 14, 2026
	31709 => array( '/mCMjoWYSP9LSVCnQBEdramXuI4u.jpg', 1422, 800, 'The Lego Movie', 'other', array( .57, .29 ) ), // Webtoon and Warner Bros. Animation Develop Four More Projects No One Asked For
	31708 => array( '/ezk6gCvmIntgBnHPyPgnzWplXIP.jpg', 3840, 2160, 'Melancholia', 'film', array( .5, .29 ) ), // Kirsten Dunst Joins Minecraft Movie 2, and That Sentence Exists Now
	31707 => array( '/r9Uag3612PYhxXGXZBr1biKmmOP.jpg', 1422, 800, 'MaXXXine', 'other', array( .56, .38 ) ), // Halsey, Avan Jogia, and Lilly Wachowski Walk Into a Psycho-Sexual Horror
	31706 => array( '/aquTdNuaS2wHOl7FPLMIRTOpIGg.jpg', 1442, 811, 'The Legend of Zelda', 'film', array( .49, .25 ) ), // Nintendo Moves Zelda Up a Week, as If That Changes Anything
	31705 => array( '/glgG9e7D8Dt2lgacRivTNXXXpQl.jpg', 3840, 2160, 'Remain', 'film', array( .45, .45 ) ), // Shyamalan’s Remain Tests Through the Roof
	31704 => array( '/ynxSZeXKfW44XjbgT5XBJiYU9Qp.jpg', 1280, 720, 'Ride with the Devil', 'film', array( .64, .3 ) ), // Ang Lee Returns to Frontier Brutality
	31703 => array( '/jpND43JypRNFLl5RAWJWCehfmTa.jpg', 2360, 1328, 'Teenage Sex and Death at Camp Miasma', 'film', array( .56, .31 ) ), // Schoenbrun Takes Orgasm Anxiety to Cannes
	31702 => array( '/6CBW7fD4uNIVKw5mjEuYkXykqDO.jpg', 1904, 1071, 'Heart of the Beast', 'film', array( .67, .26 ) ), // Ayer, Pitt, and Paramount Bet September on a Tested Thriller
	31676 => array( '/hvouos17lFHsVE0Ty9wGqf0XE9u.jpg', 2119, 1192, 'Heart of the Beast', 'film', array( .59, .6 ) ), // What Would Make You Show Up for a David Ayer Movie in September?
	31675 => array( '/slXFyQ3Qi3cSag06zUYa5oGBD2X.jpg', 3691, 2076, 'Brokeback Mountain', 'film', array( .42, .3 ) ), // Ang Lee Goes Back to the Frontier for Gold Mountain
	31674 => array( '/zyHVjaLxEMv8IJ7Wq1K34nunFXH.jpg', 1920, 1080, 'Teenage Sex and Death at Camp Miasma', 'film', array( .45, .35 ) ), // Jane Schoenbrun’s Cannes Entry Is About Not Being Able to Come
	31673 => array( '/dLHAfnUMaNOfdqHVyxmwfP8hno.jpg', 2119, 1192, 'Heart of the Beast', 'film', array( .56, .28 ) ), // David Ayer’s Brad Pitt Vehicle Gets September Slot After Heavy Testing
	31666 => array( '/1dvwjXGXCKcC84B5Tgc2wIWU3at.jpg', 3840, 2160, 'The Crow', 'film', array( .43, .46 ) ), // Alex Proyas Is Making a Bahrain Leader Biopic, Which Tells You Everything About Where His Career Is Now
	31664 => array( '/lRkyCZpnGvM1eJfAtQT7jpy8pnw.jpg', 2755, 1548, 'Frankenstein', 'film', array( .52, .35 ) ), // Del Toro Says Netflix Embraces Theatrical, Which Is Convenient Now That It Does
	31663 => array( '/5ebRNjx8NBrEjxPZoc0BT7yB6xU.jpg', 1920, 1080, 'Pan\'s Labyrinth', 'film', array( .6, .55 ) ), // Cannes Loads Up on Filmmakers Hollywood Won’t Properly Fund
	31662 => array( '/4oYaZcYovt34sd60X2IL0ayg2js.jpg', 3840, 2160, 'Moana 2', 'other', array( .47, .33 ) ), // Josh D’Amaro Says He’s a Risk-Taker While Inheriting the Safest Studio in Hollywood
	31661 => array( '/hMPiomqJRLhX9FNkkqQNYffbWM0.jpg', 1844, 1037, 'The Sixth Sense', 'film', array( .55, .45 ) ), // Shyamalan Claims Remain Tests Higher Than The Sixth Sense
	31650 => array( '/yRDU00odN8kHIFJQobkoCKcL6Le.jpg', 1920, 1080, 'Fantasia', 'film', array( .62, .4 ) ), // Disney Animation’s SVP Says We Will Never Automate Taste, Which Is True but Also Beside the Point
	31648 => array( '/wI6Ur8jQm3fU7pzDvGSbLNkOLvY.jpg', 1422, 800, 'Spring Breakers', 'film', array( .21, .13 ) ), // James Franco Says He Has Landed His First Studio Movie in a Decade, Because Redemption Arcs Are Back in Fashion
	31646 => array( '/rdOoRz7GOakmkkI1oIufQmqkKoH.jpg', 2859, 1608, 'Behemoth!', 'film', array( .54, .4 ) ), // Tony Gilroy’s Behemoth! Screens to Positive Reactions, and Yes, It Is a Musical
	31645 => array( '/x3CfypAK7OOP5KIbnGHX0HjH2Bt.jpg', 3200, 1800, 'Butterfly Jam', 'film', array( .5, .29 ) ), // Kantemir Balagov’s Butterfly Jam Collapses Under the Weight of Its Own Premise
	31644 => array( '/ae8RmfrVaFkWabGHcjLd5vTcLLd.jpg', 2560, 1440, 'Wildwood', 'film', array( .5, .4 ) ), // LAIKA’s Wildwood Trailer Lands as Stop-Motion’s Most Ambitious Swing This Year
	31634 => array( '/uRX55IogUFUoFolR059mPHs1jSG.jpg', 3200, 1800, 'The Man I Love', 'film', array( .63, .45 ) ), // Cannes 2026 Is Stacked with Palme Winners, Oscar Directors, and the Exact Kind of Prestige Anxiety the Festival Feeds On
	31633 => array( '/tD57AJBVWgZEQpJkWIlPbRuYHNz.jpg', 3840, 2160, 'The Electric Kiss', 'film', array( .47, .38 ) ), // Pierre Salvadori’s The Electric Kiss Opens Cannes with Lush Design and No Competitive Pressure
	31632 => array( '/3vTCu8B3nqFEmDebOV3w1C1spOb.jpg', 2080, 1170, 'Avatar: Fire and Ash', 'film', array( .61, .29 ) ), // Avatar: Fire and Ash Hits Disney+ After a 196-Day Window, Which Is the New Quiet Part Out Loud
	31631 => array( '/fosoUUjpi5pTCrGTtODAaMoCfZJ.jpg', 3840, 2160, 'Camp Rock 3', 'film', array( .59, .35 ) ), // Camp Rock 3 Returns in August Because Disney Needs Its Catalog to Work Twice
	31630 => array( '/tWNE8pcs9yx1BkKoYDpIaaI6ksN.jpg', 2844, 1600, 'Blade Runner 2049', 'film', array( .62, .47 ) ), // Canada Wants to Make AI Pay for Its Sources, and the Scramble Is Already On
	31621 => array( '/fC6tB2vkYnk3mokYPXApvyD1Tw9.jpg', 1920, 1080, '28 Years Later: The Bone Temple', 'film', array( .59, .46 ) ), // Alfie Williams Just Reminded Everyone That 28 Years Later 3 Might Still Exist
	31620 => array( '/iLGbLmi6aE97U7ma50CnH4aGWfj.jpg', 3840, 2160, 'Parallel Tales', 'film', array( .37, .4 ) ), // Cannes 2026 Asks You to Pick a Favorite in a Lineup That Barely Includes Hollywood
	31619 => array( '/uSQiyCUEiquQDKuGSq5juFcNIzZ.jpg', 1336, 752, 'The Odyssey', 'film', array( .61, .28 ) ), // Christopher Nolan Defends Travis Scott Casting With an Argument That Might Be Worse Than Silence
	31613 => array( '/kinOKufC8g1txcIA37PN5CZM9bS.jpg', 1342, 755, 'Cinema Paradiso', 'other', array( .58, .39 ) ), // Vuelta Group Hits Cannes With 15 Films and a Commitment to Theatrical That Feels Like a Rebuke
	31612 => array( '/5l58tPlYA1JaacBvcojq3YMQyL5.jpg', 1600, 900, 'Norma Rae', 'film', array( .6, .5 ) ), // Hollywood Labor and Incentive Politics Are Converging in Ways That Should Worry Everyone
	31611 => array( '/tfKxFPq4lel0bL80H0C6kGYKGEq.jpg', 3840, 2160, 'The Nun', 'other', array( .37, .45 ) ), // Gary Dauberman Is Adapting Nat Cassidy’s Rest Stop, and the Premise Is Already Doing the Work
	31610 => array( '/ghc6HdqRCVq4exg8jMnfcTPvGa1.jpg', 3840, 2158, 'Carol', 'other', array( .56, .35 ) ), // Vicky Krieps and Rooney Mara Are Starring in a Paris-Set Romance, Which Sounds Exactly Like What It Sounds Like
	31609 => array( '/pzUz1pvhZRXQImPSDxk94VtoVNo.jpg', 500, 750, 'Rex Reed', 'face', array( .5, .23 ) ), // Rex Reed, 1937–2026
	31608 => array( '/1NAUkx0sDtk5X1T5JA2EzUmNVGR.jpg', 1920, 1080, 'Ally', 'film', array( .37, .4 ) ), // Bong Joon Ho Is Making a Family-Friendly Animated Film, and NEON Already Bought It
	31607 => array( '/o6M5dAijMkJBMS8JfhrijXQvkBV.jpg', 2226, 1252, 'Is God Is', 'film', array( .57, .48 ) ), // Is God Is Opens Strong, and the Hype Might Actually Be Earning Itself
	31606 => array( '/ts7n0CLOO356npwLr7J5tk3YVFN.jpg', 2848, 1602, 'Mission: Impossible - Fallout', 'other', array( .39, .27 ) ), // Tom Cruise Circling Aneesh Chaganty’s Doppelgänger, Because Of Course He Is
	31518 => array( '/sa8xMTPHkAMPeiiIFZImBKjO49b.jpg', 3840, 2160, 'Silent Friend', 'film', array( .56, .5 ) ), // Lunara Film Journal — May 10, 2026
	31488 => array( '/lbRx0NYsWg11aVho3y8P3UEM4Ur.jpg', 1280, 720, 'Pencils Down! The 100 Days of the Writers Guild Strike', 'film', array( .36, .5 ) ), // Lunara Film Journal — May 10, 2026
	31451 => array( '/lsQco8hSdbfun2ZbF2muTPcGJtw.jpg', 1369, 770, 'A Quiet Place Part II', 'film', array( .5, .3 ) ), // A Quiet Place Part III Is Shooting in New York, Which Means Krasinski Is Chasing Scale Again
	31450 => array( '/neRLILl7WyqOjkaIhqFBkYxLxxp.jpg', 3684, 2072, 'Backrooms', 'film', array( .57, .31 ) ), // Kane Parsons Got Osgood Perkins as a Producer, Which Is Either Perfect or Very Funny
	31449 => array( '/wnU52CWhHw1DVmm97y2CUrUO4Ir.jpg', 3840, 2160, 'Michael', 'film', array( .54, .4 ) ), // Michael Holds Like an Event, Not a Biopic
	30789 => array( '/4oP5OJXPgUb8r9rwk1juhQSZlmU.jpg', 1451, 816, 'The Matrix Resurrections', 'film', array( .58, .28 ) ), // Village Roadshow Pays Warner Bros. $57M to Walk Away From The Matrix Resurrections
	30788 => array( '/4uaHnYDDpUTj0nCg6YqBKab50YW.jpg', 2855, 1606, 'The Batman: Part II', 'film', array( .47, .4 ) ), // Matt Reeves Teases The Batman Part II Test Shots and Snow Tires
	30787 => array( '/fnjAw2MfurvwgxkWPeNp1qWXkTr.jpg', 1422, 800, 'The Neon Demon', 'film', array( .6, .35 ) ), // Nicolas Winding Refn Says The Neon Demon Inspired NEON’s Name
	30786 => array( '/rppDpqZ3HLEx45yGYTjrref6S3o.jpg', 1366, 768, 'Stay Hungry', 'other', array( .5, .4 ) ), // Sally Field on Jack Nicholson Pulling Her Out of The Flying Nun Wreckage
	30580 => array( '/96Hbb47qKTTyyA7cyePkwJlHQUI.jpg', 1280, 720, 'The Adam Project', 'film', array( .62, .57 ) ), // Shawn Levy Continues His Quiet Dominance of the Netflix Mid-Budget Space
	30579 => array( '/7XzfTpfRVgkTPRoZVb94FefCa4r.jpg', 1920, 1080, 'War of the Worlds', 'film', array( .47, .4 ) ), // Bekmambetov Says the Quiet Part Loud
	30578 => array( '/qyeOKowkZJLrFEHM7BnJmaODvh5.jpg', 2135, 1201, 'Fitzcarraldo', 'film', array( .6, .47 ) ), // Herzog Yanked His Film From Cannes Rather Than Accept a Lesser Slot
	30577 => array( '/kJ1Hrev4gcI8BHfoMYct549jLLd.jpg', 1842, 1036, 'Chicago', 'film', array( .57, .29 ) ), // Zellweger and Spacek Together Is the Kind of Casting That Used to Happen More Often
	30406 => array( '/fVIDpFS8BtncVEOXizr2bSTnw2y.jpg', 2978, 1675, 'Mortal Kombat II', 'film', array( .57, .28 ) ), // Mortal Kombat II and The Devil Wears Prada 2 Fight for Weekend Crown
	30405 => array( '/AsnZYgCKfB4OXvzoJrw4Ld7mp89.jpg', 1920, 1080, 'Buffet Infinity', 'film', array( .36, .4 ) ), // Buffet Infinity Constructs Horror Entirely From Fake Commercials
	30404 => array( '/nyGJjd9ALDpGFHEaGoZ1DLB0zUE.jpg', 3840, 2160, 'The Emmy Awards', 'film', array( .42, .4 ) ), // Television Academy Backs California Post-Production Tax Credit Push
	30403 => array( '/hvqPovqDllqmgNR0Djtzcta6ToE.jpg', 3840, 2160, 'The Matrix Resurrections', 'film', array( .6, .5 ) ), // Village Roadshow Pays Warner Bros. $57 Million to Exit Matrix Resurrections
	30402 => array( '/9JVTQNCN4zUF0IfShUvsOFsmo1Q.jpg', 2560, 1440, 'The Batman', 'film', array( .5, .5 ) ), // Matt Reeves Teases Snow and Batmobile Treads for The Batman Part II
	30401 => array( '/hpwOMOdTb8PoQzlmu3nNwkt2Vo2.jpg', 2857, 1607, 'The Neon Demon', 'film', array( .51, .46 ) ), // Nicolas Winding Refn Says The Neon Demon Inspired NEON’s Name
	30400 => array( '/cnuB1HfYzdAt3s5DbZybFsPuJ.jpg', 1920, 1080, 'Bucking Fastard', 'film', array( .5, .45 ) ), // Werner Herzog Pulls Bucking Fastard After Cannes Refuses Competition Slot
	30399 => array( '/cLbMxcIGmOQBB0GDDr0nhRg8LKV.jpg', 1841, 1036, 'Carrie', 'other', array( .5, .4 ) ), // Zellweger and Spacek Break Long Silences for Julia Cox Debut
	30387 => array( '/96JyuB6RInlm6IadPShO7k1wiPp.jpg', 3594, 2022, 'Star Wars: Starfighter', 'film', array( .5, .46 ) ), // Shawn Levy Stays Employed
	30386 => array( '/h6OM4ljxsHtbTlJ1wEFk5t7gMcF.jpg', 1280, 720, 'War of the Worlds', 'film', array( .56, .31 ) ), // Timur Bekmambetov Would Rather Be Streaming Than Respected
	30218 => array( '/6nB8iBTHfcB3ICSv2nKyBsHKv3D.jpg', 3676, 2068, 'Michael', 'film', array( .43, .5 ) ), // ‘Michael’ Closes In on ‘Bohemian Rhapsody’
	30219 => array( '/7ESJiB3EHkouDmLSy4jdAlXxzh9.jpg', 1707, 959, 'Panic Carefully', 'film', array( .5, .4 ) ), // Sam Esmail Pushes ‘Panic Carefully’ to April 2027, Quietly Building Hype
	30170 => array( '/5xrsoxnO5BQvPnJuGJjfJlFyh0s.jpg', 3840, 2160, 'City of God', 'film', array( .58, .5 ) ), // Fernando Meirelles Returns With a Ralph Fiennes Ensemble and a Netflix Film Already in the Can
	30169 => array( '/oSrQwU3e1QtetiVX0uEmWTPqIj6.jpg', 3200, 1800, 'Do the Right Thing', 'film', array( .5, .45 ) ), // Spike Lee’s “Double Down” on Michael: A Masterclass in Creative Gymnastics
	30159 => array( '/wC4Jz96xypyRi114Cq1fjemFUTw.jpg', 3840, 2160, 'The Odyssey', 'other', array( .61, .28 ) ), // The new trailer for Christopher Nolan’s The Odyssey will premiere Monday on The Late Show with Stephen Colbert
	30158 => array( '/ioGlZohe3jmaH2TSmSWJVRjHoMT.jpg', 3724, 2093, 'Narnia: The Magician\'s Nephew', 'film', array( .56, .5 ) ), // Greta Gerwig Picks the Lock: Is Netflix’s Wardrobe Finally Swinging Open for Theaters?
	29685 => array( '/1J9pj4uMCcd2SoBJqhHYn8ESc68.jpg', 2080, 1170, 'The Devil Wears Prada', 'film', array( .51, .31 ) ), // Streep Leveraged Prada Twice, Once in 2006, Once Last Week
	29680 => array( '/5PPUpd6gT1z2JyPg5QL44RzXDxc.jpg', 2564, 1440, 'The Girl with the Needle', 'film', array( .67, .72 ) ), // Strong Books von Horn’s English Debut, A 1938 Adaptation Escape Picture
	29679 => array( '/utThiPxEIswNN0QSlsP090qheqU.jpg', 1920, 1080, 'You Were Never Really Here', 'film', array( .51, .59 ) ), // Ramsay Calls It Her 2001, Phoenix Walks Into the Arctic
	29620 => array( '/3Q570pbqn48RnDzR20PmpPfzyDG.jpg', 1681, 946, 'The Devil Wears Prada 2', 'film', array( .5, .5 ) ), // The Prada Math Still Works
	29602 => array( '/pfHmfNcDpt1jc95HjCZAMianjh5.jpg', 3072, 1727, 'Parasite', 'film', array( .44, .57 ) ), // Bong Goes Animated, Neon Goes Patient
	29578 => array( '/5z2mJLAM6pbJcjECVItZkfnPt4c.jpg', 1920, 1080, 'The Beekeeper', 'film', array( .54, .4 ) ), // Ayer and Statham Do the Math
	29560 => array( '/9KDUV9OHXRCalfzOmk7BomqBfa1.jpg', 1545, 869, 'Lee Cronin\'s The Mummy', 'film', array( .53, .45 ) ), // Cronin’s The Mummy Struggles for Identity
	29559 => array( '/srgsydOqmy9oBGK6uBteJm7QqE.jpg', 3840, 2160, 'Parallel Tales', 'film', array( .5, .35 ) ), // Farhadi’s Parallel Tales Ahead of Cannes
	29558 => array( '/v68cVspeNHIbSWKMubHAu5qRvF3.jpg', 1408, 792, 'Spaceballs: The New One', 'film', array( .47, .4 ) ), // Moranis Returns to Comedy’s Fold
	29557 => array( '/1JTncU2aUhhs70qhuPMHnLr3svL.jpg', 2119, 1192, 'Heart of the Beast', 'film', array( .53, .28 ) ), // Ayer’s Heart of the Beast Finds Its Fall Spot
	29556 => array( '/ozVCpUo1e4D0HB042sWbJ0b3hnV.jpg', 2080, 1170, 'Manhattan', 'film', array( .66, .28 ) ), // Allen’s Madrid Film Goes Quiet
	29555 => array( '/r4qvNC8l7DZdyXvvEdvDObVUhGl.jpg', 1920, 1080, 'Mad Max: Fury Road', 'film', array( .42, .45 ) ), // Theron Misreads the Room
	29554 => array( '/1NASQR44h6Q9DIk5y6hBuWaZxrN.jpg', 3840, 2160, 'Nope', 'film', array( .44, .37 ) ), // Peele’s Stall Is Becoming the Story
	29553 => array( '/lIlYN2kwYCykgT2cbZOGlLwm64G.jpg', 2858, 1608, 'The Batman', 'film', array( .46, .4 ) ), // Reeves Finally Lands His Dent
	29552 => array( '/of63w9sIa27mV83TfglafvAWp0W.jpg', 1920, 1080, 'The Running Man', 'film', array( .48, .28 ) ), // Powell Needs a Hit, Not a Nostalgia Play
	29540 => array( '/mP5txCEUI50lrMPtMmb4MTPGmtl.jpg', 3200, 1800, 'Red Rocket', 'film', array( .55, .45 ) ), // Baker Finally Gets Paid
	29539 => array( '/98Gou2hyrtbhQv6I7R6MnMxIQzH.jpg', 3840, 2160, 'The Savant', 'film', array( .52, .36 ) ), // Apple Finally Moves the Series It Didn’t Want to Explain
	29538 => array( '/zPEckPBA5r1dsVtSf02yG5REqtC.jpg', 1921, 1080, 'Practical Magic', 'film', array( .61, .34 ) ), // Practical Magic’s Cult Did the Studio’s Job for Them
	29537 => array( '/9Z9n4bkwyuiovRy2ZgZl7H1QccR.jpg', 2020, 1136, 'Doctor Strange', 'film', array( .5, .5 ) ), // Marvel’s Visual Bureaucracy Finally Cracks
	29535 => array( '/hqaIrwrAC4hfsfo8kQI269Klc7R.jpg', 2172, 1222, 'L.A. Confidential', 'film', array( .51, .18 ) ), // The Comeback Kid Industrial Complex
	29527 => array( '/7tgLFtYrlVuXV3AbiCRE52Ytaho.jpg', 1566, 881, 'Almost Famous', 'film', array( .48, .5 ) ), // Amazon Buys the Rom-Com, Skips the Theater
	29526 => array( '/5EG3RmLmKUylyospU70NbWoeTEl.jpg', 2460, 1384, 'Terms of Endearment', 'film', array( .46, .3 ) ), // Terms of Endearment Returns — Daniels and Oprah Try Again
	29525 => array( '/4kZfdomQknIN3BWXkbDRxumq8TT.jpg', 3840, 2160, 'Red Rocks', 'film', array( .5, .55 ) ), // Dumont to Fortnight — The Snub Pattern Holds
	29524 => array( '/gZaPV53o4Fid7Xdtgp63w88FcAd.jpg', 1422, 800, 'Rush Hour 2', 'film', array( .79, .37 ) ), // Rush Hour 4’s Budget Math Doesn’t Work Yet
	29523 => array( '/oL3UOBDr6m5lh8DeRtGL6LS0RvR.jpg', 2048, 1152, 'Take Shelter', 'film', array( .46, .28 ) ), // Nichols Stays Home Again
	29522 => array( '/i1tyq4PGFRThadXOJwBxQIAOByV.jpg', 2222, 1250, 'Dark City', 'film', array( .55, .41 ) ), // Proyas Bets AI Can Finish What Budgets Couldn’t
	29521 => array( '/zWWy3iFAHyIEmvEDTQeQitu4DfB.jpg', 3840, 2160, 'Crouching Tiger, Hidden Dragon', 'other', array( .52, .45 ) ), // Lubezki Out, Richards In — Lee’s Gamble Gets Sharper
	29520 => array( '/82oaiKCSgsXUiQ5rvMWu5HrQgiL.jpg', 3840, 2160, 'Artificial', 'film', array( .5, .3 ) ), // Guadagnino’s AI Play Screens Hot
	29519 => array( '/dVsHY2PPAiFhhPD5x9pmOBZd8tB.jpg', 3676, 2068, 'Michael', 'film', array( .42, .4 ) ), // The Critic-Audience Gap Has Become the Story
	29513 => array( '/i1M3omHLWzcOZxN4bblHEX0kahY.jpg', 1282, 720, 'Lady Vengeance', 'film', array( .52, .32 ) ), // Park Chan-wook Gets His Western
	29502 => array( '/woR6ejgcER7RzjlCD1yg7ms9OfD.jpg', 1920, 1080, 'The Mummy', 'film', array( .6, .27 ) ), // Universal Reshuffles the Legacy Deck
	29501 => array( '/ktElke2GVYzpydOt6VA2QLxYUjO.jpg', 1420, 799, 'Fjord', 'film', array( .48, .42 ) ), // Stan Disappears Into Mungiu’s Romania
	29500 => array( '/1Na0T9sHgfRzMM0eth0hoqFyDh9.jpg', 1426, 802, 'Mission: Impossible - Fallout', 'film', array( .64, .38 ) ), // McQuarrie Takes the Battlefield Bet
	29498 => array( '/coyHrYHD2xHhDoYD6o4uwoJ2o7b.jpg', 3840, 2160, 'Toy Story 5', 'film', array( .57, .45 ) ), // Toy Story Grows Up (A Little)
);
