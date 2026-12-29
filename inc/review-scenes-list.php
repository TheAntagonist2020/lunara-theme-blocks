<?php
/**
 * The scenes in the text of a review, chosen by eye (inc/review-scenes.php puts them there). The long
 * Journal articles stand at the end.
 *
 * Review or article => its scenes, in the order of the text: the picture at TMDB with its size, a line
 * of the text word for word, and what the picture shows.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	// RRR (2022)
	1600 => array(
		array( '/gJlBuKhO4UEub0sNAaBnKSudrYu.jpg 3529 1985', 'what if they had been friends?', 'Two men stand side by side. One lifts a white flag.' ),
		array( '/3VAMRmDUSvDfIRpSy4SIUIG6caf.jpg 3531 1986', 'Neither hedges for a second.', 'Two men fight with fire and water in front of a palace full of lights.' ),
		array( '/ecgDcoiR8ms6ffC1t646lFK3H3l.jpg 3571 2009', 'He will not kneel.', 'Bheem jumps from a truck with 2 torches. Wild animals leap out around him.' ),
	),
	// Tár (2022)
	1646 => array(
		array( '/yekVz5qlatzYHHaPV9eJj5LMg0t.jpg 1820 1023', 'Somewhere in the apartment a metronome has started by itself.', 'Lydia sits beside burning candles in a dark room.' ),
		array( '/nQphZgIEOAzUIlfivtJFLw7yOGo.jpg 1429 804', 'Watch the hands, always moving, shaping air even in ordinary conversation.', 'Lydia raises one hand in front of her students. They sit around her with their instruments.' ),
		array( '/nLtMBcfOckp21hUV0cR49GZv8iE.jpg 1429 804', 'she is not admiring a conductor, she is auditing one.', 'Lydia conducts the whole orchestra. The musicians look at her.' ),
	),
	// Hamnet (2025)
	7524 => array(
		array( '/vypUDliwI0b5Tsd5bVvZydgcFDp.jpg 2880 1620', 'hands always tending, always making, always at work.', 'Hands reach into green plants and dark earth.' ),
		array( '/xyozjtiYVFp204yx4brCmlBcPqB.jpg 3840 2160', 'who rages at a world that keeps running', 'Agnes stands alone under the roof beams of an old attic.' ),
		array( '/dwvIpwOu0akiF4JV3doEGYW0H3u.jpg 2144 1206', 'His face during the reading is the face of a man waiting to be thanked.', 'Shakespeare looks out of the dark. Warm light falls on one side of his face.' ),
		array( '/hSXEI0yKQufpBwwK1whpPiJIZJ3.jpg 2048 1151', 'the woman who paid for it, watching it from the cheap seats', 'A full crowd stands in a round theater of wood with an open roof.' ),
	),
	// Once Upon a Time in Hollywood (2019)
	7552 => array(
		array( '/etZZjWfzzIUpt4wqrydyqZ7bUkw.jpg 2815 1583', 'Amber, low, already leaving.', 'Rick and Cliff drive through the city, seen from the back seat.' ),
		array( '/zLN3pL1TAFaR1WwtXExyDRvKAWX.jpg 2843 1599', 'And then, this is the part that got me, the film gives Rick his talent back.', 'Rick sits in costume and reads a book. A young actress reads beside him.' ),
		array( '/nZnS0CadSzabsGtBs1jGXlqh9DX.jpg 1537 864', 'She does not need dialogue because her presence is the point:', 'Sharon watches a film in a dark cinema, with large glasses. The light of the projector shines behind her.' ),
	),
	// One Battle After Another (2025)
	7806 => array(
		array( '/eDKwZV4KqhyNxQJIxJCG3ypNVOY.jpg 1366 768', 'Bob Ferguson cannot remember the passphrase.', 'Bob holds a telephone and waves with one hand.' ),
		array( '/cVDCHYTzL3WgcZ0OV3iNLNbNB38.jpg 1366 768', 'Sergio’s politics are presence: showing up, staying put', 'Sergio stands in his dark karate school. Neon lights shine in the street behind the windows.' ),
		array( '/6WcAQnoL6DQ9K912V90RpWNpQgU.jpg 3840 2160', 'You ride it, stomach first.', 'A steep road goes up and down through the desert.' ),
	),
	// Crime 101 (2026)
	27732 => array(
		array( '/M5i1U1Hn1iB6Gd2BvP7MgcuZat.jpg 1429 804', 'The nighttime freeways are here.', 'The lights of Los Angeles and its freeways from the air at night.' ),
		array( '/eXIkSdmNpQXUAMD66wuVz4HsmcR.jpg 1429 804', 'Layton understands where these people live.', 'A detective points at a map of Los Angeles County with a stick.' ),
		array( '/wCfaudQaTHa7GhrAd31OuqnwtSm.jpg 1429 804', 'Every time he shows up the pulse climbs.', 'A man with bleached hair holds a gun close to the face of another man.' ),
	),
	// Greenland 2: Migration (2026)
	27734 => array(
		array( '/uklY09XnDPYp5tqcte1mQVAkxhc.jpg 1522 856', 'The survivors are on the move now.', 'People walk in a long line over dark, empty land.' ),
		array( '/5a2beWa9PnP2mAAwmx9bqtw88LC.jpg 1525 858', 'Each time the frame widens, the people inside it shrink.', 'A person with a backpack runs through a storm. Lightning falls in the distance.' ),
		array( '/s0R6CTDZGNzilwjEQjvNvuLoFfT.jpg 1525 858', 'you have stopped leaning toward the screen', 'A yellow lifeboat floats between the roofs of a flooded town.' ),
	),
	// Primate (2026)
	27748 => array(
		array( '/l8YKB6Z03PiWmSNtNB7VK5WA7Yi.jpg 3840 2160', 'he has taught you the house.', 'Ben sits at the edge of the pool at night.' ),
		array( '/2HJDzXgZhZQdO7ayujmP8UzCiZM.jpg 1998 1124', 'the movie never explains him.', 'Ben shows his teeth in the dark. A young woman sits behind him.' ),
		array( '/dHSC3EacWNPWz6oGeMBSL5oo2HQ.jpg 1920 1080', 'who moves toward the chimp and who hangs back', 'Ben, in a red shirt, reaches for a hand that somebody holds out to him.' ),
	),
	// Project Hail Mary (2026)
	27750 => array(
		array( '/jMv9g0gVu1OzVWHx6tAw89mVBO1.jpg 1920 1080', 'Wonder is not childish.', 'Grace floats behind a round door, far away in the dark ship.' ),
		array( '/t1v0zTDeWrzFmRdr2JqijtVcRUl.jpg 1920 1080', 'This is not a deep-space survival picture.', 'Grace opens his arms in front of his class.' ),
		array( '/utAbS3TZkHjEKixuW5ATzO77ZtB.jpg 3840 2160', 'Two minds can choose to meet as allies instead of threats.', 'A human hand and a hand of stone meet in golden light.' ),
	),
	// Psycho Killer (2026)
	27752 => array(
		array( '/tPN6b1KOS775qcmrxyEsAArnr6x.jpg 1401 788', 'Sit with that setup for a second.', 'A person walks between police cars and a black car on a snowy plain.' ),
		array( '/3uPZCwyIPsd78AO3IL1ChGeKyWQ.jpg 2848 1602', 'She has the grounded intelligence to make genre mechanics feel credible;', 'Jane looks through the windshield of her car.' ),
		array( '/kt9p1cS4O72aSeFRGQzlLuI1mY4.jpg 3840 2160', 'The Satanic Slasher is mask, ritual, brutality, cut to the next scene.', 'The killer looks at his mask in a mirror.' ),
	),
	// Return to Silent Hill (2026)
	27754 => array(
		array( '/wZh1eR5wlOnVF44vzmfeP1OuC2a.jpg 2800 1575', 'The fog is correct.', 'James looks into the fog of an empty street. A red sign shines in it.' ),
		array( '/w08UXjAMAAGoAt4MhL7RVGPxzZt.jpg 2845 1600', 'what can James not face?', 'Burned hands reach for James in orange light.' ),
		array( '/oYBNQhlAo4ER4pkqs13FCA001HO.jpg 2000 1125', 'Pyramid Head was punishment in uniform.', 'Pyramid Head stretches out his arms between rusty bars.' ),
	),
	// Send Help (2026)
	27758 => array(
		array( '/elYL6WznmCgrLrIhtlWAgkLwd02.jpg 1429 804', 'It is a woman standing still.', 'Linda stands on a beach and opens her hands.' ),
		array( '/68dWeIu8GmGFhQjuFAb6nBvUajU.jpg 1429 804', 'The office is gone.', 'Bradley and Linda sit on the ground in front of a hut of leaves.' ),
		array( '/6XLMjYXumzGeG33DXjJVj9Q4SyM.jpg 2857 1607', 'every time Bradley tries to help on the island and fails catastrophically', 'The face of Bradley, very close. Green leaves shine behind him.' ),
		array( '/bOKTGQTGt2HCHN2amXnTg8UCVYU.jpg 1429 804', 'You watched what winning required.', 'Linda screams. Her face and her shirt are full of blood.' ),
		array( '/fWIC2lrrdDJIvPvmzYM5VBZ5YWQ.jpg 1429 804', 'The island strips these two people down to what they actually are', 'Linda and Bradley stand far apart on a beach in the evening light.' ),
	),
	// The Strangers: Chapter 3 (2026)
	27770 => array(
		array( '/yVNQWm7a5KWiwT4faNR58f0JBwK.jpg 1920 1080', 'The masks keep arriving.', 'A dark figure stands in the aisle of a church. Candles burn at the altar.' ),
		array( '/8Fsw9vkHUBrEYQ0pE8Ke0tE9isl.jpg 1920 1080', 'Take the meaning out of the randomness and the mask is merchandise.', 'A figure with a sack over the head touches the white mask of another one.' ),
		array( '/vx8EjwAiI0XwY68jaaEPDv9zykP.jpg 1920 1080', 'As Maya, the trilogy’s throughline, she gives this film more than it earns.', 'Maya stands in purple light. Blood runs down her face.' ),
	),
	// Undertone (2026)
	27774 => array(
		array( '/pqHdlDdl99WWBoxhIdBRvxfr89K.jpg 3200 1800', 'One ear on the recording she has been sent, one ear on the room around her.', 'Evy holds her hands over her ears. She has tears in her eyes.' ),
		array( '/2Mo2fN22DnZKOR0V3zZ3Cyd13aN.jpg 2560 1440', 'You see exactly two people on screen:', 'The mother of Evy lies in bed in a dark room.' ),
		array( '/r3XuqXrSgdYvOwOW9ZwAWuHPGTq.jpg 3200 1800', 'doorways that show you half of what you need:', 'A wheelchair stands in a dark blue room behind an open door.' ),
		array( '/ixDnyzJ9pelqByCe680i2FUIVim.jpg 2560 1440', 'until the listening stops being about the haunted couple’s tapes and becomes about the sound of her mother sleeping', 'Evy sits with headphones at a laptop. One lamp is on, and the rest of the house is dark.' ),
	),
	// The Rip (2026)
	28019 => array(
		array( '/LSGKNJklbgcuJfbQyi0AzjamfM.jpg 1369 770', 'The best scene in The Rip is the one where nobody does anything.', 'Two men stand still in an empty green room.' ),
		array( '/odSTBMEd8duu3KbXj7FyQZDOV15.jpg 1401 788', 'a silence gets handed a caption.', 'Two people sit in a dark green office. Nobody turns on the light.' ),
		array( '/oqcHRZpszc9P4eFowCokzSONOwF.jpg 1390 782', 'The money is a ghost, exactly as he wanted.', 'Two dark figures stand in front of a row of barrels in blue light.' ),
	),
	// Good Luck, Have Fun, Don’t Die (2026)
	28043 => array(
		array( '/16iHe9Ye8cQ2bH5Nr45oU7uTP4S.jpg 2236 1258', 'the end of the world now has to compete with notifications for our attention', 'People hold up their phones to film a giant cat in the night.' ),
		array( '/2q1cDevnu9mrRojUcv7YWgrGiLP.jpg 3099 1743', 'That scene should have been the foundation of the whole picture.', 'Hands put phones down on a floor.' ),
		array( '/szKykvoCLoNAb8mqBQBoK2TtR0R.jpg 3840 2160', 'Some bits are razor sharp;', 'A small robot lifts a large bloody blade.' ),
	),
	// Ready or Not 2: Here I Come (2026)
	28046 => array(
		array( '/zJRA7zs9wAQfJD1X4E2DXgEGygt.jpg 3000 1684', 'Every botched murder was a class joke.', 'Casino chips lie in blood on a table.' ),
		array( '/6aHyEfbuqksFI0x7iJaDSpmZhcF.jpg 3000 1684', 'In the handful of scenes where the script lets them just be sisters', 'Two women covered in blood stand in front of a drum set.' ),
		array( '/bmxKCMZsGVSeWcDi185zlTfIRh0.jpg 3000 1684', 'a handful of electric minutes cannot carry a film', 'Grace aims a gun in the dark.' ),
	),
	// The Super Mario Galaxy Movie (2026)
	28056 => array(
		array( '/y8P0vpsL8kD8tWeskLpeAsJJ5Kn.jpg 2860 1609', 'Ask me whether I had a great time and the answer is an immediate, unapologetic yes.', 'Luigi, Mario, Yoshi and Peach fly through space.' ),
		array( '/A8oJkKXMVFPAR2jM2hkaAG0MaiS.jpg 2576 1449', 'Rosalina’s storybook.', 'Rosalina stands in a garden at night with her hands together.' ),
		array( '/fthbqcKXs5Ko5BPdj96PVk75smc.jpg 3840 2160', 'Manufactured delight is still delight if it lands.', 'Many small stars in bright colors smile at the viewer.' ),
	),
	// Wuthering Heights (2026)
	28469 => array(
		array( '/g1Lg6diroyAlC0YDyZuSzC4MZB9.jpg 3840 2160', 'On paper, everything here should leave claw marks.', 'Catherine stands in a red dress in the fog. A dark figure waits behind her.' ),
		array( '/d74ouHWUhbk4Dr3qD0Rtp1EaPQz.jpg 3840 2160', 'It is a picture of obsession rather than obsession itself.', 'A woman with a long braid presses her hands against a pink wall.' ),
		array( '/yeOj3yt4nKWHdRFIfR7yjFK9f9z.jpg 3840 2160', 'The moors should register as freedom so wild it curdles into self-destruction;', 'A man sits alone on a hill above the wide moors.' ),
	),
	// Faces of Death (2026)
	28596 => array(
		array( '/u5OWf9gPAF2yts1DJEzxV5GUXXt.jpg 2441 1372', 'curiosity, revulsion, anticipation, laughter that curdles halfway out of the body.', 'Two people look at a laptop in the dark. What they see shocks them.' ),
		array( '/dbt6AwcDm5vYM8lGsnR65C1k1S5.jpg 1600 901', 'This is a creator whose crimes exist for the file, the act subordinated to the upload.', 'A man with a taped mouth stands in front of a camera.' ),
		array( '/5fPHCKaOBfZWyQx5Ai77vmSpdp.jpg 3840 2160', 'Even the margins understand the cruelty.', 'A woman smiles behind a phone. The phone shows a bloody video.' ),
	),
	// Lee Cronin’s The Mummy (2026)
	28797 => array(
		array( '/glZi1TnYHf3y0SthGg941XwcBNA.jpg 2978 1675', 'A family opens a sarcophagus and finds their daughter inside.', 'A wrapped body lies in an open coffin.' ),
		array( '/uzE99VNs5rrW1BYf8RYDYA0WxVd.jpg 2834 1594', 'There is no joke here.', 'A gray hand reaches for the face of a frightened woman.' ),
		array( '/5aO8GbjstB18HZtlfYmu17fvWJW.jpg 1560 878', 'A movie with texture where this one has only bile.', 'An old book lies open on a desk. One drawing shows a man who fights a monster.' ),
	),
	// The Bride! (2026)
	29392 => array(
		array( '/f4R9pMyrlOvQHQIVrfX8JG5AsrF.jpg 3840 2160', 'The Bride is new.', 'The Bride sits in a golden laboratory full of machines.' ),
		array( '/59dldIkJz5aqjUsJBzrjwUhYWIO.jpg 2844 1600', 'Gyllenhaal trusts Buckley further than her own screenplay does.', 'The Bride lies in the dark. She lifts one arm into the light.' ),
		array( '/1KrtzX9iiECbwb7WqQFRqmcBz72.jpg 2254 1268', 'The musical numbers keep puncturing a grief tone that cannot absorb them.', 'A man in a tailcoat and the Bride stand on a stage. She points at him.' ),
	),
	// The Drama (2026)
	29429 => array(
		array( '/jTeZiE5IW18Q7MOoJfYiynGaBrV.jpg 3840 2160', 'Then Emma speaks.', 'Emma and Charlie sit at a dinner table with friends and wine.' ),
		array( '/qZvzyb1VoF4Vf1hmYfkLCJTjwNX.jpg 3840 2160', 'she has earned the right to detonate.', 'Rachel sits at the table in warm light and speaks.' ),
		array( '/6gQeRuByOwHHo6e8hYeOUDD6Or0.jpg 1849 1040', 'The catastrophe is the comedy.', 'Charlie sits at a table in his wedding suit. His white shirt is full of blood.' ),
		array( '/3QYnv5ZYwENDTDks4ccOZA7cCa7.jpg 3840 2160', 'trusting you to feel where the laughter is coming from', 'A woman laughs at a table. A couple sits across from her.' ),
	),
	// Get Out (2017)
	29934 => array(
		array( '/vaVTSn7f7AkzgEoch5DalrIQ5OV.jpg 1422 800', 'The scariest thing in Get Out is a spoon.', 'Two hands hold a blue and white cup and a spoon.' ),
		array( '/5xcAdE9BboECc1YShQ5zfSzyHC4.jpg 2253 1267', 'And then the film produces its great image, the Sunken Place:', 'Chris falls through a black space with his arms out.' ),
		array( '/x63VYE1qBX13dyKYyRyGBgd96rs.jpg 2238 1259', 'knowing does not save him', 'Chris sleeps in a leather chair in a room of dark wood. Straps hold his arms.' ),
	),
	// Oppenheimer (2023)
	29935 => array(
		array( '/ufo8aj4MykjciGZtxitvGOcGROC.jpg 3840 2160', 'Your body flinches a full beat before your mind understands what it is looking at.', 'Fire light burns on the dark glasses of a man at a round window.' ),
		array( '/b4Hrl3hQHLoZUxyCS9pz7w2nmpE.jpg 1761 991', 'The stamping swells into something deafening and arrhythmic.', 'The face of Oppenheimer in front of a blurred crowd.' ),
		array( '/cg4dcK2WO7Ap59i0PerPizEscx9.jpg 3840 2160', 'Cillian Murphy carries all of this in the eyes, and what they do is precise:', 'The face of Oppenheimer in golden light.' ),
	),
	// Scream 7 (2026)
	30222 => array(
		array( '/gIw5pL2p6Gyi7c6NW0KpM8vZfeh.jpg 3840 2160', 'the trick was never that the killer had seen horror movies.', 'Ghostface stands on a street at night. A person in a green coat looks at him.' ),
		array( '/xVFrUxxJC5r8XL8QtkHcUyEeLvT.jpg 2861 1609', 'This one turns the audience into a quiz show', 'A young woman looks at a person in a black robe in front of her.' ),
		array( '/eMlkZavzq68v8vyc8AXtU7ckkX9.jpg 1422 800', 'The corpse becomes the content.', 'A body hangs in the air above a stage, in cold blue light.' ),
		array( '/8gGzTlduD5ZWOeE1WX4lYMZFyfL.jpg 1661 934', 'Self-reference is not self-awareness.', 'A figure in the Ghostface mask stands in front of a bright beam of light.' ),
	),
	// How to Make a Killing (2026)
	30223 => array(
		array( '/50aMgIKhDU2my8gYtdgE7s95abQ.jpg 3840 2160', 'by murdering the seven relatives standing between him and a trust fund.', 'Becket sits at a table in a dark room and talks with his hands.' ),
		array( '/anJmdxnohaXzZ1Q3cpQ7SMk9CPI.jpg 3840 2160', 'You can see the better movie in Margaret Qualley.', 'Julia looks through the glass of a white door.' ),
		array( '/9tXIfsgPPnqhX3yzROhnYtps8bi.jpg 1420 800', 'Becket hedges, and the film hedges with him.', 'Julia in a white coat and Becket stand close together at a door.' ),
	),
	// Iron Lung (2026)
	30224 => array(
		array( '/4rmjTqfa7lzDy5pg3rj2GTPpne9.jpg 1964 1105', 'That second is the movie at full power.', 'A bright light falls on the old gauges of the submarine.' ),
		array( '/tbyh1EiwKi3nqHwKmKjioGZARfx.jpg 3840 2160', 'That is real suspense.', 'A hand moves over a map. Small red lights shine below it.' ),
		array( '/aml0Ebf37DjvUEnGM1VwAMowESJ.jpg 2560 1440', 'There was nobody in the room.', 'A man sits alone at the controls in the dark.' ),
	),
	// Mercy (2026)
	30225 => array(
		array( '/6eiPNevgFdbVVShQF8eWhBNx5T8.jpg 2000 1125', 'Then the premise sits down, straps itself to a chair, and never gets up.', 'The accused man looks to the side. Red letters stand in the air in front of him.' ),
		array( '/24AmQwURM0UCTsRlBcvZLkbi5mi.jpg 3840 2160', 'the sense that he might do something', 'A police officer rides a flying motorcycle.' ),
		array( '/chlcSU66Bokhj6KkWcchBcQ4Slt.jpg 1514 851', 'Its screens are not windows;', 'A news speaker talks in front of a picture of a sunset.' ),
	),
	// The Wrecking Crew (2026)
	30226 => array(
		array( '/anZAqqI0rR8mBNk7RN53RojmkV.jpg 2866 1612', 'two people, one place, and something worth losing.', 'Two men stand close together at the sea and read a paper.' ),
	),
	// Obsession (2026)
	30245 => array(
		array( '/xJxGW0wfnNheuBsh7KGgwGo4bLP.jpg 2506 1410', 'Everything the movie is going to do is already sitting on that table.', 'A man and a woman sit together at a party. Wooden blocks lie on the table.' ),
		array( '/aJNHKRM5BiGroXGPDhrHeAnSWQ3.jpg 3840 2160', 'Whether you see desire or dread in that dark shape is your call.', 'A dark figure stands at the door of a dark room.' ),
		array( '/8ZpIZvmXfWL31tSbBCl0P0Ei9IX.jpg 3469 1951', 'the threat is already in the body, and the camera’s only job is to keep looking.', 'Nikki stands in a living room and smiles.' ),
	),
	// The Moment (2026)
	30246 => array(
		array( '/hqzPJfmmoVDb9w8dWUHhGKCMmoV.jpg 1423 800', 'Instead she made this:', 'Three people sit at a mixing desk in the dark. One of them works at the controls.' ),
		array( '/8W9RxiGiMZIqbiBGumMXm3qw7Nq.jpg 1920 1080', 'The people around her mostly help.', 'A young woman leans forward in a tiled room. A man stands behind her.' ),
		array( '/1epdxPVEJ21Jc0OTkbDJjoYSXwZ.jpg 3840 2160', 'In the stretches where the film gets out of her way, Charli can actually act.', 'A close view of Charli in warm light.' ),
	),
	// 28 Years Later (2025)
	30262 => array(
		array( '/zMu0enA2VJcmWADHp6dReLeDNDk.jpg 1657 932', 'The island is still sealed off from the rest of the world.', 'A narrow road runs through the sea to the island.' ),
		array( '/uUgHbXpCkrt4MxPfYbJ5j7OOCi3.jpg 1934 1088', 'Grief, standing up against the sky.', 'A tower of skulls stands on green grass, between tall pillars of bones.' ),
		array( '/jt1MakXQbDGwvBPenVYxB9u3G6k.jpg 3840 2160', 'Kipling wrote soldiers breaking under the monotony of their own feet;', 'A small figure stands beside a large tree in the last light of the evening.' ),
	),
	// Blue Moon (2025)
	30263 => array(
		array( '/qxvB1sm45XPQylVzIKeHECHbntl.jpg 1920 1080', 'The joke that costs its teller everything.', 'Hart sits at a table and holds up a playing card.' ),
		array( '/5q7bNnUodWeHcBoTkdbH7khVdNl.jpg 1920 1080', 'Time does not merely age an artist.', 'Hart stands alone between two dark curtains.' ),
	),
	// Bugonia (2025)
	30264 => array(
		array( '/eTuiWYkBs0JF3BWRsb0P8wxeQgK.jpg 3840 2160', 'For ninety minutes the film hands you a comfortable seat above them.', 'The CEO sits in a dark car and looks out. She wears black sunglasses.' ),
		array( '/kMtUDuZnHDjiXtusgoDKL581wpq.jpg 3840 2160', 'What if the presentation is not strategy but camouflage?', 'A white mask with red light in the eyes and in the mouth.' ),
		array( '/yNIJNXcMvDV7lTDjolHq0hsFKV3.jpg 1280 720', 'Ceilings press down.', 'Bare feet on a mattress in the dark.' ),
	),
	// Die, My Love (2025)
	30266 => array(
		array( '/qIYV710egcWSQlZziIrLeyw9aV9.jpg 1428 803', 'Then it loses her again.', 'Grace crawls through high grass toward a man in a red shirt.' ),
		array( '/uLA2kuXqXU7koRZ2eIMomA7HpoC.jpg 1920 1080', 'The baby is not the villain.', 'Grace sits in front of an open refrigerator and spits out a drink.' ),
		array( '/q5yXvaCmyWjLYgNa5sAsWmE1Zld.jpg 1300 731', 'Grace’s time is no longer chronological, so the film’s is not either.', 'Grace runs through a forest at night. The trees turn into blue lines.' ),
	),
	// Eddington (2025)
	30267 => array(
		array( '/8Vko5ERMFuK3n8fYfq4OgcMuri9.jpg 1920 1080', 'two men on the same street, and the street cannot hold them both.', 'Joe stands in the middle of a street. Ted waits far away on the other side.' ),
		array( '/ySxa0EenHHqt6h792Ot7bnvMqwr.jpg 2560 1440', 'The sleepless night after he understands what Ted Garcia has been to his wife Louise.', 'Joe lies awake. The blue light of a screen shines on his glasses.' ),
		array( '/tTCBdAq08ONmOh56rBtuK4BFr5r.jpg 1920 1080', 'Whatever gets said first becomes what happened.', 'The words NO PEACE burn on the ground at night.' ),
		array( '/78tVmj4arnW7rQtKREDNtnqh6nb.jpg 2901 1632', 'A COVID-19 Western is exactly what it says it is.', 'Joe stands in a supermarket with a full cart. He wears a white hat and no mask.' ),
	),
	// F1 (2025)
	30268 => array(
		array( '/39XBt4C3kWXTrPzXzXQJaMkXmZg.jpg 2078 1169', 'What you see is what a human being sees inside a machine running at the edge of its physics:', 'The view from the seat of a race car at night.' ),
		array( '/nlgP4HvNJE24DOxPu2vEy3XLDpo.jpg 2840 1598', 'Space compresses at two hundred miles per hour;', 'Two black race cars fly through a curve. Everything around them is a blur.' ),
		array( '/oibRvsl3yyn9AolqtI9D0QbKYom.jpg 3840 2160', 'Confident, damaged, charming, very good at the thing he came back to do.', 'The eyes of Sonny Hayes behind the glass of his helmet.' ),
		array( '/54NaCNKJwRO4dUtVgmmKkGpqPRt.jpg 1920 1080', 'real cameras photographing real speed at real locations', 'A race car throws up a cloud of water on a wet track.' ),
	),
	// Final Destination: Bloodlines (2025)
	30269 => array(
		array( '/7TgqUH6VyX2Wj7wdrzZw504UGNh.jpg 3050 1716', 'Skyview Tower, 1969.', 'Iris runs through a restaurant full of fire.' ),
		array( '/qOWWbofk0Keb2DsQD5RLMoOVWLI.jpg 3050 1716', 'Two hours of this and you distrust your own furniture.', 'The view out of the tube of a scanner. A young man stands in the dark room.' ),
		array( '/iGsC3qjbKaW7QuUZjUa2vEwQpwd.jpg 3050 1716', 'explaining Death’s design to unlucky kids', 'A young woman looks at a thin piece of glass between her fingers.' ),
		array( '/kskU0lXuukhY48hMeCYdJsr0KiE.jpg 3051 1716', 'Each set piece opens with a topic sentence you are desperate to ignore', 'People on a floor of glass, seen from below. A round chandelier shines over them.' ),
	),
	// Frankenstein (2025)
	30270 => array(
		array( '/5o2U6DawjAuXwggNHuYeZJg43Oe.jpg 1959 1102', 'toward the window, toward the doorway, toward the empty space where an audience would sit.', 'Victor opens his arms in the light of a window. The Creature does the same behind him.' ),
		array( '/7EDofOX5XuyBdI8a4VuujzYBHOW.jpg 1920 1080', 'Her first meeting with the Creature is the emotional center of the whole thing.', 'Elizabeth and the Creature face each other in the dark, beside a candle.' ),
		array( '/h4d6s9C6ehejS1CWg8Czuc6pHNQ.jpg 1280 720', 'It is the quietest, most radical act in the film.', 'A figure in furs stands on the ice and looks at a ship far away.' ),
	),
	// Friendship (2024)
	30271 => array(
		array( '/tEfQuycma9cS5GPvX4aH1QISCwU.jpg 1736 977', 'Five men in a finished basement.', 'Craig wears a blue boxing helmet in a basement. Other men stand behind him.' ),
		array( '/eEMqRkX0djOkitawwhyiWg7Gh22.jpg 3840 2160', 'He stands one beat closer than the social geometry allows.', 'Craig and Austin sit close together on a sofa and smile.' ),
		array( '/siX1fAQlR0hbxUxqef9wdcM3Gqe.jpg 1766 993', 'She is not mad at him anymore.', 'Tami works at the kitchen sink. Craig stands behind her in the dark.' ),
		array( '/jM3BDUtD8nmjamv5RO6Dz9OltcB.jpg 1707 960', 'remains exactly the man Tami has already sized up', 'Craig and Tami stand in a dark tunnel with flashlights. The light is red.' ),
	),
	// If I Had Legs I’d Kick You (2025)
	30272 => array(
		array( '/hHN4iGAu0sCYvR0oaFmemKXDnVV.jpg 3840 2160', 'You cannot stop looking at it, and neither can Linda, the woman who lives beneath it.', 'Linda leans on a green wall and looks up.' ),
		array( '/qfX9eJOl5oxDe9GLpooI1j3y6j8.jpg 3200 1800', 'even in the one room built for her to be heard, she is not heard.', 'Linda lies on a couch and lifts one hand. A man in a blue sweater sits beside her and takes notes.' ),
		array( '/w1GKderb40G3Li1PayJPxrh2iYr.jpg 1920 1080', 'Byrne will not be talked about the same way after this.', 'A close view of Linda. She tries to smile and almost cries.' ),
	),
	// It Was Just an Accident (2025)
	30274 => array(
		array( '/bO8KnnPsI5DsZrwWxeNOciZdqEg.jpg 1920 1080', 'Vahid puts the man in the trunk of his own car.', 'A van stands in the dark under a tree. Its red lights shine on the grass.' ),
		array( '/stDi1YdS2cA780Ob22ox8xmTQOp.jpg 1920 1080', 'The passengers never harden into symbols;', 'Five people sit close together in the back of a van and argue.' ),
		array( '/tuO6untCSsOD2WysWBaNJzfrTDV.jpg 1920 1080', 'The dispute keeps tipping toward farce, and Panahi lets it.', 'Vahid looks at his cigarette beside the van. A bride and a groom sit behind him.' ),
	),
	// The Life of Chuck (2025)
	30275 => array(
		array( '/qbbZvxC8OYT4eCYOtvXbgYog0Gw.jpg 1920 1080', 'The internet is dying in waves.', 'A glowing blue picture of Chuck fills a window at night. A woman sits in the dark below it.' ),
		array( '/tS5jMdRLagGFipvN1YGjngst7eD.jpg 2056 1157', 'Hiddleston is not doing movie-star dancing, loose and charmed and forgiven in the edit.', 'A man in a suit walks over a sunny square. A drum set stands at the right.' ),
		array( '/tSppbJ0i9hC4kvbypurWB8oePId.jpg 3200 1800', 'Act One reaches back to where the steps came from.', 'A boy in a tailcoat and a girl in a pink dress dance at a school ball. Blue lights shine behind them.' ),
	),
	// Marty Supreme (2025)
	30276 => array(
		array( '/5QWTfnwdkVNZjDvCEHsTTALaLaz.jpg 2247 1264', 'Because the table is small enough to feel like a universe one person could actually rule.', 'Two men play at a green table in a dark hall. Men in suits watch them.' ),
		array( '/cqe1Fu4PRea3WzQ9uBk25dmLIh0.jpg 2251 1266', 'Every line is a hustle.', '2 men kneel on a basketball court and play at a very small table.' ),
		array( '/tQLhxHwHCClyyUPrVJMOCRRg0Lf.jpg 3840 2160', 'reminds the camera inside of a minute how to fall in love with a face', 'Kay Stone in a black hat and a white collar looks up, in black and white.' ),
		array( '/a6pX7AN2osaxmSPL8Ce3WCb4GVz.jpg 2144 1206', 'The pairing is obscene and funny and deeply sad in the same breath.', 'Two people play table tennis against a seal with a white collar.' ),
	),
	// Materialists (2025)
	30277 => array(
		array( '/2KgDsTxXdobnZsdqbYXN2Z4ua6t.jpg 3684 2072', 'Harry is not a villain.', 'Harry sits at a wedding table in a black suit and smiles.' ),
		array( '/sNuDhXgsNqZMhofcBj5SaedwxnI.jpg 3684 2072', 'The best thing Evans does is deny John any nobility.', 'John looks at himself in the mirror of a small bathroom.' ),
		array( '/wSa6BKBTUJbxKd961xVOcpK5nlO.jpg 3684 2072', 'She knows the math.', 'Lucy and a man stand face to face below long strings of lights.' ),
	),
	// Mission: Impossible: The Final Reckoning (2025)
	30279 => array(
		array( '/82mzBXzZCk6IwvBBhzEFkM2Il95.jpg 3200 1800', 'Loose torpedoes slip free and drift down the corridor like slow bombs.', 'A diver with a lamp moves through the flooded corridor of a submarine.' ),
		array( '/3ncZfpJA1vozJb5zs0NNIHPb3Po.jpg 3598 2024', 'The irony is ruinous.', 'A blue light with a thousand rays fills the whole picture.' ),
		array( '/pcw4m5WjuQvZZDvVG8UDIp2uWeR.jpg 1920 1080', 'The biplane climax, to be fair, does what the submarine does, only louder.', 'A yellow and a red biplane fly along a steep mountain.' ),
	),
	// No Other Choice (2025)
	30280 => array(
		array( '/s9WnknzUB39vX7fAy9hziMvKqP7.jpg 2843 1600', 'The murder is never the horror here.', 'A hand in a white glove covers the face of a man. The other hand holds a gun.' ),
		array( '/dla07cPVV8QLvRLdcUvZXbye2A1.jpg 2843 1600', 'List the rival candidates who would beat you to it.', 'The face of Man-su in the black glass of a tablet, above his own application.' ),
		array( '/gLT8Dn31HipZ8tplfm8oLJIp2eq.jpg 2258 1270', 'A Lady Macbeth this good deserved the screen time the corpses got.', 'Man-su and his wife stand side by side and listen to a visitor.' ),
	),
	// Sentimental Value (2025)
	30282 => array(
		array( '/kBqzpcZ022O5L0qvLL47FT4KNvq.jpg 1920 1080', 'It is a claim about families.', 'Two women lie close together on a bed. One of them holds the other.' ),
		array( '/vOc6gfKd5t6E96aAKw4SoDJ2aUL.jpg 1956 1100', 'The house is not a location.', 'An old red house with a carved gable stands between trees.' ),
		array( '/660wPHQtyanLAfu41n94GSu4M6H.jpg 3840 2160', 'A pathetic old man who mistakes provocation for connection.', 'Gustav stands alone on a wide beach.' ),
		array( '/h2mWi7gKIyI5yrvFEYC7jyrBO1.jpg 1950 1097', 'Both positions get their full weight', 'An old man and a young woman sit across from each other at a small table. A window stands between them.' ),
	),
	// Sirat (2025)
	30284 => array(
		array( '/qAoYk14bEgwn6hgq7RTwB7JVdv9.jpg 1724 969', 'Hands stacking speaker cabinets into a black wall at the foot of a Moroccan canyon.', 'A long wall of speakers stands in front of a canyon.' ),
		array( '/jaX8FSZU28POnQ1dcgPOoScgGaI.jpg 3665 2062', 'by the changed posture of people who have heard enough', 'A man in a gray undershirt stands beside a camper van in the desert and calls out.' ),
		array( '/cDudXEyo7Czut57kDAY64J48Au6.jpg 1845 1038', 'Procedure is scarier.', 'Luis screams in the desert. A man stands behind him.' ),
		array( '/c6LXcv9D70NpftZX1j0Z3umXhoK.jpg 2260 1271', 'Crossing is the point.', 'A woman looks over the empty desert. A man stands behind her.' ),
	),
	// The Smashing Machine (2025)
	30285 => array(
		array( '/7bY4PbD6SNe4wKBGkVi9ZnmTEKH.jpg 1920 1080', 'The fights happen at the edges of the frame.', 'A fighter lies on his back on the floor of a gym. His arms are spread wide.' ),
		array( '/wzMaIvsLkj4HvBDU2ks5qmvHXrI.jpg 1920 1080', 'The tenderness is not a bit he does;', 'Dawn holds Mark in her arms in a locker room.' ),
		array( '/gt1elcfBSYQek5RPBHbZhKakqK8.jpg 2556 1437', 'The doc has the one thing no scripted picture can buy:', 'Dawn looks through a small camera.' ),
	),
	// Superman (2025)
	30287 => array(
		array( '/htg8R62nAwh8PEVFLGPwftH6WSS.jpg 3670 2064', 'Hope is a discipline, not a naivete.', 'A fortress of ice stands in the snow under a bright sun.' ),
		array( '/pZPSTnc315zTtunHHjhQj3sJP7y.jpg 3566 2006', 'And the chemistry between her and Corenswet is not romantic-movie chemistry.', 'Lois and Superman sit face to face at a window at night. Colored light moves over the city behind them.' ),
		array( '/iQ6HVnungWQmS6UCocQjvtbiIdB.jpg 3840 2160', 'a velocity you feel as wind actually catching him', 'A small Superman flies out of a cloud of dust that fills a whole street.' ),
		array( '/pqZdgNmHg38vQhpnR8OPAhbhOb3.jpg 2377 1337', 'Fifteen years of genre exhaustion, and the answer was to let the guy be nice.', 'Krypto the dog looks at Superman in the snow.' ),
	),
	// The Secret Agent (2025)
	30288 => array(
		array( '/ogsKt1YGq7g8ObfKBrbhvuBcxWT.jpg 1401 788', 'He is not a spy in any glamorous sense, and the film never pretends otherwise.', 'Marcelo leans on a window sill. The white buildings of Recife stand behind him.' ),
		array( '/qSFR1G5KKwuLYA41hOUM3LnD7uE.jpg 2859 1608', 'It plays, at first, almost as comedy, the jaunty rhythm of ordinary 1970s commerce.', 'People wait in the wide hall of an office with high columns.' ),
		array( '/hyWVOnzfWLC0yGFlxTHS904Sazt.jpg 3840 2160', 'In a state built on erasure, pressing record is a revolutionary act.', 'Old tape cassettes with names and dates from 1977 lie in a box.' ),
	),
	// Train Dreams (2025)
	30289 => array(
		array( '/pvvZZCMeNeN8lL93wAULXtJxSpG.jpg 2880 1620', 'He works, he loves, he loses, he keeps going, and the film treats that as enough.', 'Robert stands as a dark shape in front of a burning forest.' ),
		array( '/7aoCIzgcEJJ8RKxfLP7vN08ncNz.jpg 1920 1080', 'These two love each other the way working people love, without declarations', 'Robert, Gladys and their small child play beside a river, seen through a window.' ),
		array( '/1TAXbC8xcWoDEejRJYqg9ramanO.jpg 2880 1620', 'The forests are beautiful, dangerous, and indifferent, all three at once.', 'Robert stands in front of a very high tree in a dark forest.' ),
	),
	// Weapons (2025)
	30290 => array(
		array( '/wJ20rOZ1VgkCqv1jeOQB2Brny9k.jpg 3200 1800', 'Home is supposed to keep children in.', 'A boy stands at a window at night and holds the curtains open.' ),
		array( '/8ASH1sGCR6Bwuw9BdNl7X7QzS30.jpg 3200 1800', 'He plays competence.', 'Alex sits alone in an empty classroom.' ),
		array( '/LQEschgEJpzkQg4VJ0DLLtUOMb.jpg 2858 1608', 'Then there is Gladys.', 'Gladys wears a red wig, large glasses and bright lipstick.' ),
		array( '/xqNaD34sDaH4JU35ALdYcFrXfMJ.jpg 1422 800', 'He treats the supernatural as one more logistical problem in an already degraded life', 'A young man in a black cap stands at the glass counter of a shop and speaks.' ),
	),
	// Lurker (2025)
	30301 => array(
		array( '/y64pJdRMCnTnKiz3FR9Qwi1hb2t.jpg 2738 1540', 'A quick glance back at the doorway, checking that he is still allowed to be there.', 'Matthew stands in a doorway and looks into the room.' ),
		array( '/zsBlXr2SlnRTeTcd2psarye3L1e.jpg 2748 1546', 'a camera willing to sit with people until the room gives up the rules nobody says out loud.', 'Friends sit around a breakfast table. One man stands behind them.' ),
		array( '/6LnCtvAjTFmlPnNRtHt9E4ZjswD.jpg 1920 1080', 'Pellerin is a study in arrival.', 'Matthew takes a picture with a small camera at night.' ),
	),
	// Bring Her Back (2025)
	30334 => array(
		array( '/sKTodPyxKF5FPg1GUjjITXqyR6Z.jpg 1920 1080', 'No heroes arrive.', 'A child stands in the dark in front of a lit window.' ),
		array( '/gXkSeYTfvCBcSaubV3Q94VQmHwR.jpg 2677 1505', 'The voice stays tender while the wrong thing happens.', 'Andy looks down. Laura, in sunglasses, leans close and speaks to him.' ),
		array( '/vAYM9mbavr9qLKHQY5bllUhOFuA.jpg 3840 2160', 'It whispers, and the whisper keeps going after the lights come up.', 'The face of Laura in purple light.' ),
	),
	// Conclave (2024)
	30336 => array(
		array( '/9FIlMCzILJQfwA08quDmipfCdyg.jpg 1422 800', 'the most interesting person in the room is never the one chasing the top job', 'Cardinal Lawrence stands in a dark red room and listens to a woman on a chair.' ),
		array( '/3JRFcqa6plaYr9K5Ql0afoy0rCB.jpg 2199 1237', 'so you can read the political weather off the frame before anyone says a word', 'A few cardinals sit together in a dark theater with blue-green seats.' ),
		array( '/d47YIEUmheWIYk5U0DEqNvxQGfl.jpg 3840 2159', 'The bad coffee, the back-channel notes', 'Three cardinals smoke in front of an ochre wall.' ),
	),
	// The Bone Temple (2026)
	30351 => array(
		array( '/oN0gZfD15TesAWTUx0No6DHD5O5.jpg 3839 2160', 'a boy is handed a blonde wig and a new name, and the room treats it like a baptism', 'A man stands in a dark barn. A group with blond wigs sits and looks at him.' ),
		array( '/4LwzbOTxP0RpL7jVUyhsnYwcqTH.jpg 2254 1268', 'a man who eats identities and wears them as rank.', 'Jimmy Crystal and his Jimmies stand in front of a line of fire.' ),
		array( '/io2PFV7YdkGz4WLabfJAzRbIEis.jpg 2238 1259', 'Ralph Fiennes is the counterweight.', 'Kelson lays a hand on the shoulder of a large man.' ),
	),
	// Mortal Kombat II (2026)
	30760 => array(
		array( '/kKffDryQNDBNvj1tllxKDrAUZ3w.jpg 3840 2160', 'Karl Urban is Johnny Cage, and he is good.', 'Johnny Cage holds up a hand. He wears dark glasses.' ),
		array( '/spAaQJTo0k5BBxfD2DoqfJFHBaQ.jpg 2978 1674', 'The tournament is staged by people who wanted to be here.', 'A fighter holds a green ray of light in a burning place.' ),
	),
	// Passenger (2026)
	32390 => array(
		array( '/qBGZKEIDVWhkJoqJovejWiEgbf1.jpg 3840 2160', 'It is on the next empty stretch.', 'A yellow road sign shines far away on a dark forest road.' ),
		array( '/7pEgaC5A1EVIFnavCRuSphMPIPq.jpg 3840 2160', 'There are Hobo Code markings scratched into the edges of America.', 'A red figure of thin lines glows in the dark.' ),
		array( '/hl7FEzMqgpsD0RfwMzskzQoiD1M.jpg 3840 2160', 'The gap between this couple is not belief versus doubt.', 'A man in a yellow jacket stands in the light of a car. Somebody looks at him from inside.' ),
	),
	// Star Wars: The Mandalorian and Grogu (2026)
	32391 => array(
		array( '/bh5GLd9HMyYczze4r5XXRwC6N4c.jpg 2859 1608', 'It is a prologue looking for a plot.', 'The stars turn into long lines before the window of a spaceship.' ),
		array( '/janJudEgjSuXkAQef3ZAN9cJDmU.jpg 2859 1608', 'White’s Hutt heir is a slab of production design where a person should be.', 'Two large Hutts sit side by side in red light.' ),
		array( '/n7okr8KfWvuOml5r5YEQxKDAo0i.jpg 2859 1608', 'The puppet still disarms.', 'Grogu and three small mechanics look out over a desert at sunset.' ),
	),
	// Backrooms (2026)
	32582 => array(
		array( '/57qo1HmJctSRl9mTBEzeEJFfoDL.jpg 3684 2072', 'Every corridor is almost a corridor you know.', 'An empty yellow room with lamps in the ceiling runs far back.' ),
		array( '/oDTEJvZZ8zhCI6mcBNOYQWmWhXk.jpg 2756 1550', 'A chamber the red of Christmas.', 'A person sits in a chair between a Christmas tree and a red lamp.' ),
		array( '/nwlTTCHTIBtkvb70762Ug25khlV.jpg 1920 1080', 'Reinsve is why Mary’s half of the film holds.', 'Mary stands in a bright yellow room.' ),
	),
	// In the Mood for Love (2000)
	32746 => array(
		array( '/i47cBY5dHLhyGxh9TzFLL6unxw5.jpg 1920 1080', 'Doorframes, corners, hanging curtains, frosted glass, the vertical bars of a corridor.', 'Chow and Su stand behind the bars of a window.' ),
		array( '/3haRikzolotE40mu5a0bWXQOZgG.jpg 1792 1008', 'That is control so total it becomes its own form of weeping.', 'Chow and Su sit in the back of a taxi at night. Her head lies on his shoulder.' ),
		array( '/m5MlsdQ5NDdbmHBpxy1WtuKaqlD.jpg 2240 1260', 'You will already have watched a whole life go unlived in the changing of a dress.', 'Su sits in a bright green dress in a red hotel room.' ),
	),
	// Silence (2016)
	32747 => array(
		array( '/9CNALgmKy4dz2P1jO36uVKDBDGB.jpg 1390 782', 'The horror is duration.', 'Two men hang on crosses in the surf.' ),
		array( '/4Ec6Q8sbOfz0IY3ytiEOS7He0Se.jpg 1762 991', 'Nothing else in Scorsese’s filmography looks or moves like this.', 'A man walks alone over green hills in the fog.' ),
		array( '/8gWNEw4sQxXpLtdsGvUDqjuqfds.jpg 1404 790', 'the moment when the image on the bronze does the one thing the heavens never have', 'The face of Christ appears in still water.' ),
		array( '/7fC7aSZZ5n06xHgWcKWmO0uhn0T.jpg 1280 720', 'Kichijiro just keeps returning to the mud, asking.', 'A man kneels on the ground. A priest bends over him.' ),
	),
	// Unforgiven (1992)
	32748 => array(
		array( '/oa1QzEZ7CphzLbTguaJrgTsAlqF.jpg 2222 1250', 'broke and desperate to provide for his motherless children', 'William Munny stands before a rider. His two children look out of the door.' ),
		array( '/sxRl4NOt9rTXEpvz47nv0hWjzUX.jpg 2222 1250', 'how hard it makes you feel the weight of a single death', 'Munny and the Kid wait behind pale rocks with a rifle. Ned sits behind them and stares.' ),
		array( '/4hCOD24p1wm40uVk9qT4Gvn1AwI.jpg 3840 2160', 'he keeps only the thing he spent his life selling and now wants to renounce', 'Munny aims a pistol in a saloon. A sign on the wall forbids guns.' ),
	),
	// Bugonia (2025)
	32856 => array(
		array( '/eydYN5a2VQNR0C0gHHCACmH2kLM.jpg 3840 2160', 'You were told.', 'An old newspaper hangs on a door. It says WE ARE NOT ALONE!' ),
		array( '/3HAXRFGF2a2qaqvSbnCZ8Btwe7z.jpg 1920 1080', 'Teddy was right.', 'Teddy rides a bicycle in a red jacket.' ),
		array( '/4bf8B3lFQv9EyYt8eCfxsLlX1LC.jpg 1280 720', 'And the framework stood on a true thing.', 'Teddy looks through the net of a beekeeper hood.' ),
		array( '/yNIJNXcMvDV7lTDjolHq0hsFKV3.jpg 1280 720', 'The basement was the altar.', 'Michelle lies on a mattress in the dark. The light falls on her bare feet.' ),
	),
	// Eddington (2025)
	32857 => array(
		array( '/tk250OICryFPN8n9Blb0EZvrdwb.jpg 1920 1080', 'the first American film to understand 2020 as the year this country lost a shared reality', 'A phone films a hand that fires a gun at night.' ),
		array( '/onITHCzHZWnVOPHzBtxeBQP8nW9.jpg 1280 720', 'Start with the mask, because the mask is the whole movie.', 'Joe stands in a shop without a mask. Two people with masks look at him.' ),
		array( '/o34J2BJerVeVcOVPzcWmflAGAtW.jpg 1920 1080', 'Joe frames Antifa, and the town accepts it.', 'A man with a gun walks through a burning field at night.' ),
		array( '/Aj6ApKPP8SwdGAgD9gHTrWXZ2Fx.jpg 1920 1080', 'Aster gives the last word, the longest word, to the corporation, not the man.', 'The lights of a small town in the desert after sunset.' ),
	),
	// The Brutalist (2025)
	32886 => array(
		array( '/hmZnqijPaaACjenDkrbWcCmcADI.jpg 3840 2160', 'surrender first, reckoning after.', 'László looks down through a cloud of sparks.' ),
		array( '/1vL3qR3O96HwUItUpOWutYEuCk8.jpg 3840 2160', 'The one aimed at the design cannot be borne', 'A hand draws a shape with a pencil on a large sheet of paper.' ),
		array( '/wRS9B6Ew6ryBVxFhE8DqbZJ5OjK.jpg 3840 2160', 'Meet this film on a laptop and you have met a photograph of a cathedral.', 'Three small figures walk between high walls of white marble.' ),
		array( '/6tjEkRbsQen9IEEyxM0wcAWPxow.jpg 3840 2160', 'Nothing Brody does in the frame was made by a machine.', 'László in a vest and a dark tie stands in a bright hall and smiles.' ),
		array( '/lC5cuFszwg0DZIfxk86aXroO8Lc.jpg 3600 2025', 'The monument stands.', 'A building grows on top of a green hill. Two cranes stand beside it.' ),
	),
	// The Gorge (2025)
	33041 => array(
		array( '/7NLUJOwPkatGx6G76M4yo2a3Bhi.jpg 1920 1080', 'So they make contact in the only way the rules leave open:', 'A woman holds up a sign. It asks: What is your name?' ),
		array( '/5DvkFuKtlDWsXRSc9klPS1uPYRn.jpg 3840 2160', 'The thing in the fog turns out to be a creature feature.', 'Two people walk through a dead forest in yellow fog.' ),
		array( '/rKHgX9S7Fj4nIyyROKpd8ymgmBU.jpg 1960 1102', 'Taylor-Joy keeps finding the wounded, watchful stillness the early scenes promised:', 'Drasa looks to the side in a dark room. Small lights burn behind her.' ),
	),
	// The Monkey (2025)
	33042 => array(
		array( '/sU3GW9CcLrCZrV32mhXNdKaYQ40.jpg 2097 1178', 'A wind-up monkey bangs a little drum.', 'The toy monkey lifts its drumstick in green light.' ),
		array( '/hU7cF7cWGVHTdwvZHiQFHQUtZX3.jpg 3840 2160', 'Both are about the thing a parent leaves behind inside a child.', 'A man with glasses sits in his car. Far behind him something burns in a field.' ),
		array( '/gQYItdVUIncSL1g0RoHqNnAf4eJ.jpg 1296 730', 'Theo James is the secret weapon.', 'A man stands in front of a glowing orange curtain.' ),
	),
	// Paddington in Peru (2025)
	33043 => array(
		array( '/pBivCeI0d1V3uFjNhH44YPHBTPu.jpg 3840 2160', 'trades the cozy London picaresque of its predecessors for a riverboat-and-jungle adventure', 'Paddington stands below an umbrella in a dark, wet field.' ),
		array( '/jmm7nUoNGTMtTzZx8xm5hbg8Qmw.jpg 3840 2160', 'The bear is the most clear-eyed person in the room.', 'Paddington gives a hard look from under his red hat.' ),
		array( '/aFrTvTM4HDauaAYSVlcERBn4Pxp.jpg 3840 2160', 'where do you actually belong?', 'Paddington holds a blue British passport in his paw.' ),
	),
	// Black Bag (2025)
	33044 => array(
		array( '/sOGXoULVdZE9L5Tk9inbm4NVA8G.jpg 2859 1608', 'Early in Black Bag, George Woodhouse throws a dinner party.', 'A woman sits at a dinner table in the light of many candles.' ),
		array( '/rUELxdSpQ5akSMaQj3EZZ943Csq.jpg 1920 1080', 'George and Kathryn never betray each other.', 'George stands behind Kathryn in golden light, with a hand on her shoulder.' ),
		array( '/hLdTBLl1t599V2431XGaQ8Pf4Cg.jpg 2156 1213', 'They do still make them like this.', 'Two men fish from a small boat on a green lake.' ),
	),
	// Eephus (2025)
	33045 => array(
		array( '/f3IKgzQecOXGFgdETEFcUsKvKVW.jpg 3840 2160', 'There is barely a score worth tracking, and nobody learns a thing.', 'An old man keeps the score at a small table beside the field.' ),
		array( '/8NWJCIFAnPmkitUrIFnkdBiQ4T4.jpg 3840 2160', 'this is a movie in mourning for leisure itself.', 'Players in red and white sit and stand in the dugout and wait.' ),
		array( '/fkDJl2QoudjZ13azGpfVX73oUei.jpg 3840 2160', 'He just lets the day run out.', 'Players stand on the field in low sun. One of them lies on the ground.' ),
	),
	// In the Lost Lands (2025)
	33046 => array(
		array( '/1ksV1zkqS2eGxMkKmZ36PMFKEkq.jpg 1280 720', 'patiently, reverently, trusting her face to carry scenes the dialogue only sketches.', 'A blue eye fills the picture. A woman with long hair stands in its pupil.' ),
		array( '/78XmERzRzmdmEsOnzf7okzuF66b.jpg 1280 720', 'All it asks is that you see the frame as a canvas.', 'A half moon behind clouds, seen through a dark round opening with points of light.' ),
	),
	// The Woman in the Yard (2025)
	33047 => array(
		array( '/6mQ9gmBJI94gP33UKQfFEznb7Ul.jpg 2800 1575', 'The power is out.', 'A match burns in front of two eyes in the dark.' ),
		array( '/6LbtqMgxE7IWHquuJjZEZcjYwG5.jpg 1696 954', 'She is the reason the film is watchable at all.', 'A woman looks to the side with fear in her eyes.' ),
		array( '/oIhozKcFVBtEeeZDpbwcxKEd06I.jpg 1696 954', 'This movie, beautiful as it is, made me aware of my seat.', 'The woman in the black veil sits on a carved chair in a field.' ),
	),
	// Warfare (2025)
	33077 => array(
		array( '/xtE7uVbkhbsskxxSvMvNRya9TDZ.jpg 1599 899', 'The present tense is mostly waiting.', 'A soldier in a helmet sits in a dark vehicle. Others sit behind him.' ),
		array( '/ivYiQIDtIukx69Pz4YCtPqI3oGD.jpg 1920 1080', 'It arrives as assault.', 'The face of a soldier with a helmet and a radio microphone, in red light.' ),
		array( '/bzemxZObEkOUGTHYxjCwynzVYlg.jpg 1920 1080', 'The film will not individuate these men the way movies usually do;', 'A soldier stands at a window. Only his shape is clear.' ),
	),
	// The Shrouds (2025)
	33078 => array(
		array( '/pwt9P8messp0b1ezCfyRPXMfTdv.jpg 1842 1036', 'This is GraveTech, the invention at the center of The Shrouds:', 'A figure in a dark metal shroud stands in a gray room.' ),
		array( '/xNeRkmus5Ls9KUCjjOsR0Rgii6p.jpg 3769 2120', 'A screen you cannot stop checking, forever, for a person who is only getting further away.', 'A woman lies in the dark with closed eyes. A small light shines above her.' ),
		array( '/rXTnHvfCxbGVSGYJEBdCmlCmHr6.jpg 1842 1036', 'Cassel holds all of it with a controlled deadness that is braver than it looks.', 'Karsh looks down. A woman with red hair speaks beside him.' ),
	),
	// Disclosure Day (2026)
	33089 => array(
		array( '/vxKljq6pbkQhFxWYHv2dj0RjWd5.jpg 2560 1440', 'A film sold as Steven Spielberg’s return to the skies opens nowhere near a sky.', 'The small screen of a studio camera shows Margaret.' ),
		array( '/qzGeUGQaNgZtckvWLZjoWItgYIG.jpg 1920 1080', 'But the beings arrive only as our own degraded folklore.', 'A person stands alone in the middle of a crop circle.' ),
		array( '/GP9Isq7t5li4R5WdrqkLvNIqez.jpg 3840 2160', 'The point was the looking.', 'Two people look at each other in blue light.' ),
	),
	// A.I. Artificial Intelligence (2001)
	33121 => array(
		array( '/m9bUv2Gum3RxNYWzc0ExUqVoFc7.jpg 1920 1080', 'And the ending everyone pinned on Spielberg’s soft heart was Kubrick’s design.', 'David stands in the dark before a glass wall. The shadow of a fairy stands behind it.' ),
		array( '/4he6tRXvDApAJozwLxg9iHwbbOW.jpg 1920 1080', 'To keep his eyes open when a single blink would give the game away.', 'David looks over a birthday cake with one burning candle.' ),
		array( '/a5KeW0xYrK6Vmf25fr2aI9uMVQO.jpg 1920 1080', 'We finally caught up to how cold, and how profound, it was the whole time.', 'A small figure floats in deep blue water between hundreds of fish.' ),
	),
	// Minority Report (2002)
	33122 => array(
		array( '/h79Zfx8xN2cCRUV6SFZMwqCYX5l.jpg 1389 782', 'The gesture screens arrived.', 'Anderton stands in front of a large curved glass screen. A man watches him from the side.' ),
		array( '/7DwuXh7wgDGggIOisjtn4JlLlTt.jpg 2177 1224', 'Is the future a recording or a forecast?', 'Hands in dark gloves hold a polished wooden ball. A name is cut into it.' ),
		array( '/sG9xLT9B3P8Ee6bzhddkqH9Rb58.jpg 2205 1240', 'Its heart belongs to her.', 'The three precogs float in their pool, seen from above.' ),
		array( '/teq0hnITXAOtVNyg7zAJhZtbiYJ.jpg 2221 1249', 'But the deepest rhyme is about sight.', 'Anderton looks up. The seers float in white water below him.' ),
	),
	// War of the Worlds (2005)
	33123 => array(
		array( '/pp3f9aEWjgsdP0uY2Al7yEhmRN8.jpg 1280 720', 'Then the thing rises, the heat ray sweeps, and awe becomes stampede.', 'A machine on three long legs stands over a street full of people.' ),
		array( '/zEZkhcmn1QxOuuNIt7Yt4GQNo00.jpg 2096 1179', 'what survival actually costs, and what a person will do to keep a child breathing.', 'A child sits on a sofa in a dark cellar. Pale light falls in from outside.' ),
		array( '/6awrY87cKKskh1LItf9UYJ20h21.jpg 2096 1179', 'keep these two kids alive, fail at it over and over, keep going anyway.', 'Ray stands in his yard. The camera looks at him through the hole in a broken window.' ),
	),
	// Ready Player One (2018)
	33124 => array(
		array( '/xHcDcsAAX7ty7hHoHIJId0DKWNh.jpg 1408 792', 'The Iron Giant.', 'A giant robot walks through a battle on an ice field.' ),
		array( '/7MZ2Nw3soJ5474lcsyyEUPNgs34.jpg 1920 1080', 'he cannot help making the OASIS gorgeous, and he means the warning completely.', 'A young man stands behind a ring of green light in a shop.' ),
		array( '/t1EhHF9C5HCVZ3YDMw9JlOISbVE.jpg 1920 1080', 'The most moving thing in the movie is not the spectacle.', 'Halliday stands in the living room of his childhood.' ),
	),
	// The Fabelmans (2022)
	33125 => array(
		array( '/i8RUxA5AxeoKmKjhk2LsEk1bzoy.jpg 3840 2160', 'The editor is the cruelest observer in any family.', 'Sammy sits in a dark closet behind the light of a projector. One hand lies on his cheek.' ),
		array( '/i0GOAE5z1fkhznThCsqUrYi5KQw.jpg 1920 1080', 'remembering is also directing.', 'Mitzi plays a grand piano in a dark room.' ),
		array( '/eZUaOxufzFWhwZ0otCX8WAL9brq.jpg 3840 2160', 'He chose the lens over the ledger.', 'Sammy films a war scene with friends in the desert.' ),
	),
	// The Phoenician Scheme (2025)
	33167 => array(
		array( '/8yK09b92yXLIYwJ7GzqDnjgCUFz.jpg 3840 2160', 'That is The Phoenician Scheme in one motion:', 'A man and a young nun look out of the door of a plane. Both look scared.' ),
		array( '/y04uJzLEVW8q0PcKSZmktRmsuj1.jpg 3840 2160', 'The style is the delivery system.', 'Korda, his daughter and a guest sit at a garden table. Servants stand behind them.' ),
		array( '/184T3I6aQ1KSgAvGzvqVQE2W2HE.jpg 1562 879', 'The daughter is the soul of it:', 'The face of the daughter in a white veil.' ),
	),
	// The Naked Gun (2025)
	33168 => array(
		array( '/lzJEG04byrMOjWHsTQxYFtLh1Da.jpg 1422 800', 'Watch Liam Neeson say something completely idiotic with his whole chest.', 'Frank Drebin Jr. stands in a door with a cup of coffee and shouts.' ),
		array( '/uJ43tLQxKABuLNEOry965KZhNZs.jpg 1408 792', 'Anderson is the other surprise, and she deserves her own sentence of gratitude.', 'Beth looks up at Frank in a club. Purple light falls on the stage behind them.' ),
	),
	// Highest 2 Lowest (2025)
	33169 => array(
		array( '/vCjupTrJ3oEI2GGral8bJ6AS53w.jpg 2247 1264', 'The call comes on the worst possible day.', 'King listens to a call. His family sits around him and waits.' ),
		array( '/4VSpsv7J28GemmsRATFMFUN3uMK.jpg 2251 1266', 'Jeffrey Wright, as King’s driver and the wronged father, is quietly the best thing in it.', 'People sit around a table at night. A man in a dark cap sits at the end of it.' ),
	),
	// Thunderbolts* (2025)
	33170 => array(
		array( '/cmqeSzNL0iQ3tw4ZDbT4AnqebjI.jpg 2859 1608', 'The team is a collection of Marvel’s leftovers:', 'Five people of the team stand close together in an elevator.' ),
		array( '/e7NUFbJWy1CLZJUrDVKyhsIzof9.jpg 1523 857', 'It is a mind folding inward, given a shape you can photograph.', 'A woman aims a gun in the one lit door of a dark hall.' ),
	),
	// Together (2025)
	33171 => array(
		array( '/5qctiaLpHmFYQ5otwg6314kwCTx.jpg 2080 1170', 'they begin, physically, to fuse.', 'Two faces in the dark, close together. Their lips touch.' ),
		array( '/vO07JCsHmSw4lyxdP2IhLf86qTu.jpg 1998 1124', 'the way love at its most total can start to feel like being devoured by the person devouring you back', 'Two eyes, so close that they touch.' ),
		array( '/iIjbPwmW8lYuqZKYaEfCqYXT7bN.jpg 2080 1170', 'And that we look at that fact, all of us, and stay anyway.', 'Two people sit close together in a cave below a beam of light.' ),
	),
	// The Fantastic Four: First Steps (2025)
	33172 => array(
		array( '/g2Wzs93aF1LUFLxOJD7EbeZSGZt.jpg 3840 2160', 'It is a kitchen.', 'Ben looks down at his stone hand. A small robot stands beside him.' ),
		array( '/xJi0BZdLNnJqA2CndhuUMRmkspy.jpg 2855 1606', 'Even the threat is scaled to the design rather than against it.', 'Galactus stands behind the Statue of Liberty. His eyes shine.' ),
		array( '/l28nFhy7WF0BVeUcaZkTCouqWwu.jpg 2848 1602', 'Somewhere inside this film is the version where the kitchen wins.', 'Sue listens to Reed in the kitchen.' ),
	),
	// The Long Walk (2025)
	33173 => array(
		array( '/wFImPiSmMTAIVCyaCnsjFaYwU3p.jpg 1920 1080', 'Watch them invent a relationship in real time:', 'Boys walk side by side at night with their arms around each other, seen from behind.' ),
		array( '/qLwVqrhwe014DGMd9oAWVbswqq8.jpg 1920 1080', 'The same gray miles.', 'Boys walk side by side in blue fog. Army cars drive behind them.' ),
	),
	// Toy Story 5 (2026)
	33224 => array(
		array( '/2sn8AT83Vt2pvpJR2MxjHrcCDH8.jpg 3672 2066', 'It is funny and bright and carefully made.', 'Jessie leans toward a green tablet with the face of a frog. Bullseye watches them.' ),
		array( '/yT0obGZEEETHsk9s3egM3puypYw.jpg 3811 2144', 'Mostly he needs someone to remember that he used to matter.', 'An old yellow toy with a big smile leans on the floor.' ),
		array( '/7Mve4FHiegf7niOSTnQoL9P5ARw.jpg 3840 2160', 'The toys sit nearby and watch the child they love vanish into the light.', 'Bonnie looks at a green tablet on the porch. Buzz and Woody watch from the side.' ),
		array( '/3Ppo9OKmi9xPSlS0L2fl8R0pFLY.jpg 3822 2150', 'which toy we would trust to look after us if we were kids again', 'Woody and the other toys stand together on the floor of a dark room.' ),
	),
	// The Death of Robin Hood (2026)
	33241 => array(
		array( '/7bnwItqPIU6Cs5fsEQCiSsf7z25.jpg 2831 1591', 'He wakes somewhere he has no right to be:', 'Robin lies on a bed in a stone room. A woman holds his head, and a girl stands beside them.' ),
		array( '/tPE86W8xbBZfbmYvRejfCdduGI4.jpg 1920 1080', 'The opening battle plays less like history than like weather that kills people:', 'Two people stand far apart on a green field. Smoke drifts below a ruined castle.' ),
		array( '/zDyuGt0y5Xk7ltgeyMvHBYNNEoG.jpg 3200 1800', 'The film mourns at a distance I could see across but never cross.', 'A man kneels at a dark lake. A second man stands on the hill above him.' ),
	),
	// Following (1998)
	99918 => array(
		array( '/gCpl06aiAGUrPrmspeqhdKVQRT1.jpg 1280 720', 'Then he follows the wrong man, and the wrong man turns around.', 'Two men climb the stairs to a door with a Batman sign.' ),
		array( '/mXSUpMyJy24mqRFjql97vBQyvzH.jpg 1920 1080', 'Then bruised and hunted.', 'A man lies on the floor. Somebody holds him down.' ),
		array( '/tPY42xYsOmozenPA0rWfAg6NTh5.jpg 1280 720', 'He buys the suit.', 'A man in a dark suit looks down in a dim room.' ),
	),
	// Memento (2000)
	99919 => array(
		array( '/sNTupCXE0KcDvzi60UeWwmVJsSH.jpg 1452 817', 'hand it over, then watch the face, not the screen.', 'Leonard sits in the dark and looks down.' ),
		array( '/gLc8TosVys0tRlmoGaHXZJhwKzC.jpg 1920 1080', 'He decides what gets written down.', 'Words are tattooed across the chest of Leonard.' ),
		array( '/7pDXZJ4p1aYYcsI1kgL8kcPbHJO.jpg 1451 816', 'Once you know everything, you are no longer solving.', 'A hand holds an instant photo of a bloody floor.' ),
	),
	// Insomnia (2002)
	99920 => array(
		array( '/tSUzRJtXFk1BVyToQ16d5DT3Lly.jpg 1422 800', 'Then a stakeout goes wrong in the fog.', 'A young police officer stands in the blue fog.' ),
		array( '/fZsJK6VE9N9eRZ6UHANLH8zavJn.jpg 1920 1080', 'Dormer’s tragedy is that exhaustion has stripped him of the ability to feel the difference.', 'Dormer lies awake on his bed and holds up a hand against the light.' ),
	),
	// Batman Begins (2005)
	99921 => array(
		array( '/nphLOK17gaD6pAT7JysBhS3ta5S.jpg 3840 2160', 'What if we meant it?', 'A man in a long coat walks past prayer flags toward blue mountains.' ),
		array( '/5xyWYXu5KZCgrA02OqG6mB6LZXf.jpg 1920 1080', 'A demon-faced bat-thing shrieking out of the dark.', 'The face of Batman as a monster with black skin.' ),
		array( '/n5kwaE3bvW24DRU2uItGVEqca28.jpg 3840 2160', 'Chicago streets standing in for Gotham.', 'Dark towers in front of a pink and blue evening sky.' ),
	),
	// The Prestige (2006)
	99922 => array(
		array( '/4pQ28Zm9kdYmaYmEy1DSolLzhSH.jpg 1280 720', 'the one with real magic in his hands and no idea how to sell it', 'Borden opens his arms on a stage. Blue light falls on his face.' ),
		array( '/3s8fvVhUl3gOITCY0HSHth8Uhrc.jpg 1453 816', 'Every line Bale delivers is written to be true from two mouths at once', 'Borden stands in a warm, dim room and looks up.' ),
		array( '/xylqRlbGyZdUPx86TIEvdU9ZLoh.jpg 1920 1080', 'Bowie walks through the arcing current and the pretending stops', 'Blue lightning fills a dark stage in front of an audience.' ),
		array( '/elUSy8lPCALHQTjUe4n4s9YBvAS.jpg 3840 2160', 'You want to be fooled.', 'A man stands alone in a beam of light on a stage. A full theater looks at him.' ),
	),
	// The Dark Knight (2008)
	99923 => array(
		array( '/sOdsXi872R0MurSif6aqnpfSHfM.jpg 3840 2160', 'a packed house realizing in the same instant that all bets are off', 'A man in the mask of a clown stands in a bank.' ),
		array( '/vipTCqwHUSikMYdkLlkMVApzUCL.jpg 3840 2160', 'The Joker does not win by blowing up a hospital.', 'The Joker walks away from a hospital in the dress of a nurse. Smoke rises behind him.' ),
		array( '/bv7MEWSHf3catpeKOSWmCYjNe8l.jpg 1920 1081', 'The interrogation scene is the summit:', 'The face of the Joker in the dark.' ),
	),
	// Inception (2010)
	99924 => array(
		array( '/9vXCbwKnvnfarmm10OqlvC3SIoA.jpg 2844 1600', 'a point man, a chemist, a forger, an architecture student who builds the mazes.', 'Ariadne and Cobb walk down a street in Paris.' ),
		array( '/5uVQ9ERsssMfoqG0q5L2NtzWBl3.jpg 1422 800', 'The point man runs logistics.', 'Arthur and Ariadne stand on a staircase that ends in the air.' ),
		array( '/c2G8CLSH2XRhuuXnnUMssvhCB62.jpg 1422 800', 'The top goes up on the table.', 'A small spinning top on a table.' ),
	),
	// The Dark Knight Rises (2012)
	99925 => array(
		array( '/6tmd5NL82JwDctIMhiogaSAUWwO.jpg 3840 2160', 'Bane is doctrine and order, a man who wants everything, on schedule.', 'Bane holds the straps of his vest in a dark hall. A black mask covers his mouth.' ),
		array( '/kEhU2sinqjqwsYBhbO9gb2jryFV.jpg 3024 1701', 'Batman Begins said fear could be aimed.', 'A burning sign in the shape of a bat shines above the dark city.' ),
		array( '/xcmcrGyQGncBXNh14t8pWDuU5wQ.jpg 1422 800', 'It arrived upright.', 'Batman walks through a street fight in the snow.' ),
	),
	// Interstellar (2014)
	99926 => array(
		array( '/mPqKyZY6YnHJVXZJ0eo7VtTPWBG.jpg 1920 1080', 'Nolan got there with a black hole imagined so rigorously the physicists published papers about it', 'The black hole Gargantua with its ring of light.' ),
		array( '/vXMNOMkRhqrtsSZY6nCGCMkRslM.jpg 1280 720', 'Hans Zimmer was handed a single page about a father, no genre attached, before he wrote a note', 'Cooper drives his truck and fights his tears.' ),
		array( '/ebEHbfUSiYR0OjT78vLARFuqFlp.jpg 2196 1235', 'This generation’s 2001 chose to love people.', 'Two fingers hold a wristwatch, close.' ),
	),
	// Dunkirk (2017)
	99927 => array(
		array( '/aad0ooSDLvQTG8o0RvtWqQxcOXr.jpg 2048 1152', 'The Mole: one week. The Sea: one day. The Air: one hour.', 'Soldiers in helmets stand close together. One of them looks up at the sky.' ),
		array( '/rSI8S4AQIP9qjlbKKs0SB4NUm3J.jpg 1488 837', 'Your chest just climbs.', 'A plane flies low over the sea, seen from the cockpit of another one.' ),
		array( '/wOcvBLTlFfsuCBxKYNTAF4h7xDo.jpg 3840 2160', 'A hundred minutes of engineered escalation, and the landing is humility.', 'A pilot stands before his burning plane on the beach at night.' ),
	),
	// Tenet (2020)
	99928 => array(
		array( '/9QDcd9EHvjp2v0of4ZAxalxV1HF.jpg 3840 2160', '“Don’t try to understand it. Feel it.”', 'A man holds up a single bullet between two fingers.' ),
		array( '/eJo55qcgKwAx9eOoXY0910n0HTU.jpg 3840 2160', 'None of it asks to be solved, any more than a dance asks to be diagrammed.', 'Soldiers stand guard in a room of red and blue light.' ),
		array( '/iGp1yKTaKSn0NaloVbUIJ28VO0s.jpg 3840 2160', 'Kenneth Branagh growls arms-dealer menace at the Bond-villain end of plausible.', 'A large yacht on a golden sea.' ),
	),
	// Kramer vs. Kramer (1979)
	100022 => array(
		array( '/cOEMQMyxgxSp8dpKK05cyVypvxT.jpg 1902 1070', 'daddy and Billy at the Tip Top Cafe, having the best morning of their lives', 'Ted shows an egg to his son in the kitchen.' ),
		array( '/pxu7qCZmL4QfozqC39REKLk4N94.jpg 1903 1070', 'By the midpoint he has learned to wait.', 'Ted reads a story to Billy in bed.' ),
		array( '/5GjtMN7vqAdkwNP6Zbth9l2OhnE.jpg 1920 1080', 'Nothing in the custody file has changed. Everything on the counter has.', 'Father and son make French toast together.' ),
	),
	// Sorcerer (1977)
	100023 => array(
		array( '/iQKVsQTcNfuReYEYrPzEw7KOr8X.jpg 1280 720', 'The truck is named Sorcerer;', 'An old red truck drives on a mountain road.' ),
		array( '/qnSnQPU2Nu9hECLl59KVUVThwbs.jpg 1280 720', 'Four fugitives rot in Porvenir, a town past the end of every road:', 'Porvenir from above: tin roofs, mud and an old car.' ),
		array( '/zOMXy8oFXWTpa7FzV878oEiAa8R.jpg 3840 2160', 'The four leads each build a separate physical language of defeat.', 'Scanlon in a dark hat in front of green leaves.' ),
	),
	// A Simple Plan (1998)
	100024 => array(
		array( '/rWUMvqvUO86KdTabP2bHBzIu5Eh.jpg 3681 2071', 'That is the whole plan.', 'A hand in a black glove reaches into a bag full of money.' ),
		array( '/mxWLU3queDSVO2g1RYs0FO4hXGh.jpg 1904 1072', 'Then there is Sarah, and Sarah is where the cold really gets in.', 'Sarah looks down in a dark brown room.' ),
	),
	// The Apartment (1960)
	100025 => array(
		array( '/mPBWlOaNkKGwsq0UeBYzx3VEP9z.jpg 1280 720', 'The glass is cracked.', 'Baxter looks at his face in a broken pocket mirror.' ),
		array( '/bZO1SiSwBpOvSsI2bytPjY4M0ry.jpg 1451 816', 'Photograph a man in that set and he stops being an employee.', 'Hundreds of desks in one endless office.' ),
		array( '/7j06iyV2mIIzRJWu70RJir55MVM.jpg 1457 820', 'Spaghetti at odd hours.', 'Baxter strains spaghetti with a tennis racket. Fran watches him from the door.' ),
	),
	// Capote (2005)
	100026 => array(
		array( '/hmo6KywkKuXZZRj6HVFXgsbczgA.jpg 1280 720', 'the tenderness is real, and it is also upkeep.', 'Capote and Perry sit side by side in a cell with papers in their hands.' ),
		array( '/7BmuWm744GaUXDvn7CQJqG8OnaK.jpg 2080 1170', 'The stillness has a job to do:', 'Capote and Nelle Harper Lee stand beside a country road under a gray sky.' ),
		array( '/wPt1KBM5molpAxPhVYW6PZQQdFI.jpg 2080 1170', 'maybe not, but the fact is, you didn’t want to.', 'The face of Capote in the dark.' ),
	),
	// Iron Man 2 (2010)
	100027 => array(
		array( '/6zINLC59ButA0fjAQIyJmFFNdjM.jpg 1442 810', 'Ivan Vanko walks onto a Grand Prix track in an orange jumpsuit.', 'Electric whips hold the arm of Iron Man on the race track.' ),
		array( '/wBtjjlOoQQU4aQgB3tBm9glze7M.jpg 3840 2160', 'The quips land.', 'Tony looks at blue lines of light in the air.' ),
		array( '/7dpUd7JMcyXo1lQtzKhV0LKL1TO.jpg 3840 2160', 'To be fair, the opening stretch earns its keep.', 'Tony stands on a stage with open arms. A huge crowd cheers.' ),
	),
	// The Witch (2015)
	100028 => array(
		array( '/u60is6K5my4GPVDYRlyBYKMPj4a.jpg 2880 1620', 'If God favors him, the axe bites.', 'William splits wood in front of the farm.' ),
		array( '/gcxenmqipyPMzsNfnyF9eTe6bW.jpg 1724 970', 'shoulders back, hands busy, trying to be useful.', 'Thomasin sits at a stream and washes clothes.' ),
		array( '/x3FRUEtFBqcbVx3NbvozR4szgEC.jpg 1920 1080', '“Wouldst thou like to live deliciously?”', 'Thomasin stands between bare trees and looks up.' ),
	),
	// The Friends of Eddie Coyle (1973)
	100029 => array(
		array( '/7BJSfyJr9KgBo1G9SembVRjEgdg.jpg 1920 1080', 'The best night of Eddie Coyle’s life is bought and paid for by the man assigned to end it.', 'Eddie stands behind a dark window. Flowers stand in front of him.' ),
		array( '/tRf1mPwHiVezVY8edzffm2q6N0e.jpg 1830 1027', 'Just business, conducted by two men who have done this dance before and know all the steps.', 'A bank robber with a mask and a bank manager stand in front of the vault.' ),
		array( '/7SJv8YIrvozdR9ZadNVt5ZKpg93.jpg 1920 1080', 'Around him, Peter Boyle plays Dillon as weaponized friendliness, warm body, cold eyes.', 'Dillon speaks on a telephone in a bar and looks to the side.' ),
	),
	// The Big Lebowski (1998)
	100030 => array(
		array( '/hKsvdTYqu85UDsfyIKVr8K1PiFl.jpg 3691 2076', 'A man in a bathrobe stands at a Ralphs checkout writing a check for sixty-nine cents.', 'The Dude stands in a supermarket in his bathrobe and sunglasses.' ),
		array( '/hjHFtAX1eNqHmMvvhD3jlXjiT22.jpg 1849 1040', 'Jesus Quintana performs Jesus, in purple, in ball-polishing slow motion.', 'Jesus Quintana stands in purple clothes and wipes a ball with a cloth.' ),
		array( '/jgEFajmhAN7scg8hbQ8YuXlRT5J.jpg 1920 1080', 'Those dream sequences are not decoration.', 'The camera looks along a bowling lane between the legs of many dancers.' ),
	),
	// Black Panther (2018)
	100031 => array(
		array( '/xhSLrHPRRgO0a0tdWWUmKcAKVOU.jpg 1422 800', 'He built a superhero lead almost entirely out of listening.', 'T’Challa stands in the water and looks down. He has gray paint on his face.' ),
		array( '/sSAiGQRkayo3M52pOTvU6ihKAJ8.jpg 1424 801', 'his rage is legitimate, his diagnosis is correct, and his cure is monstrous', 'Killmonger points a spear.' ),
		array( '/bLwHWV09XY1NyyI4aIWwuXa1Mr4.jpg 2400 1350', 'They were about Wakanda existing at all', 'T’Challa between Nakia and Okoye, in front of their ship.' ),
	),
	// Children of Men (2006)
	100032 => array(
		array( '/iGFOAjFeovClPYApASY1ezA7G8H.jpg 1920 1080', 'Soldiers lower their rifles and cross themselves.', 'Soldiers and a tank stand in front of a damaged building. Two people come out of its door.' ),
		array( '/6iCnpb0evBKvYnJmOzZmxczZwXm.jpg 1842 1036', 'It was never a prediction.', 'Theo walks past a line of police with shields. He holds a cup of coffee.' ),
		array( '/jIZILnAgzFCh5JaInwaDkpxf3Jd.jpg 1853 1040', 'A boat arrives on schedule because two dead women and two dead men kept an appointment.', 'The bow of a ship in the fog. Its name is Tomorrow.' ),
	),
	// True Grit (2010)
	100033 => array(
		array( '/a02ecZDMPMu0eGJFnA2uIbwuti0.jpg 1450 816', 'you must pay for everything in this world, one way and another, and nothing is free except the grace of God.', 'Mattie looks out of a window. The town is mirrored in the glass.' ),
		array( '/j3HuWLTosG4cEyrNzMwOyt6Ydfk.jpg 1448 815', 'the scene plays smaller than the grief that financed it.', 'Mattie stands in a shallow river and aims a gun at a man.' ),
		array( '/jRdtIxPp0Xs5boKrva1jFMgSvKl.jpg 1448 815', 'Time just gets away from us, she says, flat as a closing entry.', 'A woman in black stands on a hill between graves.' ),
	),
	// Captain America: Civil War (2016)
	100034 => array(
		array( '/lvPiuDZ1h1OqLUQ38N08bYvDyba.jpg 1436 808', '“Did you know?”', 'Captain America and Iron Man stand apart in a cold bunker.' ),
		array( '/ndyvdmHNGEG0uG5LR0K5rNOaTBx.jpg 3840 2160', 'a certainty that shades into arrogance', 'Steve stands at a window with the shield on his back.' ),
		array( '/vVYH05CcR3hyue3LNvvm03W39KP.jpg 1600 900', 'His hunt for Bucky is not vengeance in the abstract;', 'Black Panther stands at the airport. Dust blows behind him.' ),
		array( '/zWSZyGXBYKijKjjqz7xOiK3t9xo.jpg 2805 1577', 'the friendship was always the true subject, and the film knows it.', 'Captain America and Iron Man fight in a dark bunker. A bright light flashes between them.' ),
	),
	// Being John Malkovich (1999)
	100036 => array(
		array( '/cMXjXyX53PMtRVOQYgBmBpTdFak.jpg 1920 1080', 'Then comes the door.', 'Craig and Lotte look through a small door into the dark.' ),
		array( '/1LTWlT8lPp2lqaKH51IFYBJFlD.jpg 1280 720', 'The tenderest scene in the film has no human faces in it.', 'Two puppets face each other in the dark.' ),
	),
	// Isle of Dogs (2018)
	100037 => array(
		array( '/xHxiiICvGuqNmTjTq1ZlijsECRF.jpg 1408 792', 'For the cameras, he starts with Spots, the bodyguard dog assigned to his own orphaned ward.', 'A white dog sits in a cage between walls of trash.' ),
		array( '/w21fJDAu3YcBKdKNUzCQSkxCk6Y.jpg 1920 1080', 'His slow turn is the film’s true plot:', 'Atari puts his arms around Chief.' ),
		array( '/9mBwrcCbX50B7JCwIW0qFSOMmby.jpg 1525 858', 'Enormous anger, handed to you tiny, so you will actually carry it home.', 'Atari and the dogs at a small wooden hut under a pink sky.' ),
	),
	// Clerks II (2006)
	100038 => array(
		array( '/abFDbklRqCTwVs1TxNsGOpo8oa0.jpg 1440 810', 'It looks like a hangout comedy.', 'Elias and Randal stand behind the counter in purple shirts. Elias wears a yellow hat with horns.' ),
		array( '/zuvgaiXOTLV9YH5xkbxvL3ab7hK.jpg 1920 1080', 'It is a choice between two scripts:', 'Dante and Becky look shocked.' ),
		array( '/ccJaqGMoUXmLL8QQhnmG2f1dQap.jpg 3072 1728', 'The donkey sequence blows well past its job as a dare and curdles into an endurance test.', 'A man in a dark cap leads a donkey onto a stage in blue light.' ),
	),
	// Captain America: The First Avenger (2011)
	100039 => array(
		array( '/nKYL8ZzYCxFPsK1Ekg7SNXCdSyM.jpg 1920 1080', 'Sincerity has to land or it dies in the open, and this one lands.', 'Steve wears a brown jacket over a blue shirt with a white star.' ),
		array( '/eTl6NIB6g5ic7F6fiUzJaIgciMD.jpg 1280 720', 'But the retreat lands somewhere genuinely clever:', 'Captain America smiles in a blue stage costume.' ),
		array( '/feO5TIftCVVJ92nrUBzl5mDKxeY.jpg 1451 816', 'The screenplay hands Hugo Weaving a pulp caricature instead.', 'The Red Skull holds a cube of blue light.' ),
		array( '/eSEH0SQzs38Zf4eS9Gvige1PjgG.jpg 3840 2160', 'a romance built on witness.', 'Peggy kisses Captain America in a fast car.' ),
	),
	// Doctor Strange (2016)
	100040 => array(
		array( '/tGqmn7v3GYE2PYC9r0CbI8CFgwU.jpg 3840 2160', 'The film falls in love with Stephen Strange’s hands before it bothers with his face.', 'Strange stands at a window high above the city with both hands on the glass.' ),
		array( '/asUam96r6MUk5t5fgNS3lULFows.jpg 1920 1080', 'Buildings fold into themselves.', 'The streets and buildings of New York fold over each other.' ),
		array( '/ruS48KVDDf24aXKuFJiB6XqgQHQ.jpg 2560 1440', 'Everything the movie believes is right there in the bargain:', 'Strange holds up his hand beside a glowing green circle.' ),
	),
	// The Man Who Wasn’t There (2001)
	100041 => array(
		array( '/oo4bf7ksYSzcmiPh5wVoJuRWCAf.jpg 1920 1079', 'this town cannot register that Ed exists', 'Ed stands in the dark beside a white bathroom. Only his outline shows.' ),
		array( '/g45JTr948WQWfx0xCvRKbO9ic1n.jpg 1920 1080', 'They just keep taking everyone standing near him.', 'Ed sits alone in the middle of a sofa between two lamps.' ),
		array( '/k1UxtLxgOqE4R6T2GoGvTyYjT68.jpg 3840 2160', 'The state executes the right man for the wrong crime.', 'Ed stands in a gray suit. The light of a small window falls on the wall behind him.' ),
	),
	// The Ballad of Buster Scruggs (2018)
	100042 => array(
		array( '/f1QSRkTPLNilbrJlvadKPyUhesY.jpg 3840 2160', 'The opener is the Coens at their most cartooned, and they know it.', 'Buster Scruggs plays the guitar and sings on his horse.' ),
		array( '/5t3hw3VzYAvPMD3BUq3oImeslJM.jpg 3840 2160', 'And then comes Meal Ticket, the coldest twenty minutes the Coens have ever put on a screen.', 'An actor on a small lit stage at night. People watch from the dark.' ),
		array( '/Aamm0iKvjPTQmryA5JyXtezFDWX.jpg 3840 2160', 'The closer, The Mortal Remains, then admits what the evening has been all along:', 'A coach stands in front of a dark hotel in blue fog.' ),
	),
	// Straight Time (1978)
	100043 => array(
		array( '/bdUgr82l3g4QoPRbYOPKLYc3gMW.jpg 1810 1018', 'The test comes back clean.', 'Max stands behind bars in a blue shirt.' ),
		array( '/rgWkU4I2QVsKFQuwO27VDFlfjrs.jpg 1845 1038', 'Every location is a different cage.', 'Max speaks on a pay phone in red light.' ),
		array( '/95TD9txvhNM73GuVI62NbBp1yOb.jpg 1810 1018', 'he will not stop.', 'A robber in a black mask aims a gun in a shop.' ),
	),
	// Marie Antoinette (2006)
	100044 => array(
		array( '/q8KZJgZ8ScyX1ZD4iTpN581erFE.jpg 1920 1080', 'Before the credits are even done, Marie Antoinette catches you looking.', 'Marie Antoinette lies in a chair among pink cakes. A maid puts on her shoe.' ),
		array( '/xa2dHTEaaxkC2fNh8PyOcuOg2dF.jpg 1849 1040', 'Shoes, silks, champagne, Laduree pastry stacked like ammunition.', 'A plate of pink cakes, strawberries and petals from above.' ),
		array( '/kH4GaRNkFeSyq2Y1cOqIBc4tuNg.jpg 1849 1040', 'The palace was her whole country.', 'Marie Antoinette stands alone on a balcony of the palace.' ),
	),
	// Thor (2011)
	100045 => array(
		array( '/7afPprGYTKItB18o52E3crJa43I.jpg 3840 2160', 'The Asgard half is the franchise’s only honest attempt at dynastic tragedy.', 'Thor lifts his hammer in a golden hall. Rows of soldiers stand along the way to the throne.' ),
		array( '/iSv79UO3X3FA47GirMYLWL488fL.jpg 1920 1080', 'The villainy never reads as evil.', 'Loki looks down in the dark.' ),
		array( '/Aj8LmNzhyrZuPcacrilejgQ6tCP.jpg 1447 814', 'She never becomes a person whose own wants bend the story.', 'Thor walks through the desert without a shirt. A woman looks at him.' ),
	),
	// Hail, Caesar! (2016)
	100047 => array(
		array( '/qYvbpYOUPvO9iyD0FfhRXYAG5pF.jpg 3840 2160', 'This is the head of physical production at Capitol Pictures.', 'People work on a film set, seen from high above.' ),
		array( '/pmoXbuprRJqL1zWjCcxWzWW52od.jpg 3840 2160', 'The clergymen never settle it.', 'A man stands in front of three large crosses under a pink evening sky.' ),
		array( '/aXu6Ue69PVwqV2iRzX0lgMrNRRJ.jpg 2902 1632', 'The word will not come.', 'Baird Whitlock in Roman armor looks up. An older soldier stands behind him.' ),
	),
	// Avengers: Endgame (2019)
	100048 => array(
		array( '/3uE2GVshybzB0KN0DSsBS9aTTXv.jpg 1920 1080', 'the most important one, and the last time a blockbuster felt like a public ritual.', 'People walk through a large hall. The low sun shines through its glass wall.' ),
		array( '/dVSMKPEaiwujXE7kQkvixPLieHR.jpg 1401 788', 'The patter is gone.', 'Tony sits in a dark ship. He is thin and tired.' ),
		array( '/1qjS1enn14Bey78GnF0q4xWGXCm.jpg 3840 2160', 'The middle hour, the time heist, is the film’s most calculated stretch', 'A metal glove holds 6 glowing stones in 6 colors.' ),
		array( '/xuYDe1Ntxp9OOvz4aEypxmilgvr.jpg 2560 1440', 'Then the third hour pays out everything.', 'Hundreds of fighters run out of gates of golden light.' ),
	),
	// The Royal Tenenbaums (2001)
	100049 => array(
		array( '/c0XN7ujaRJzhGOiRvXT9l2XuPPj.jpg 1920 1080', 'Richie won the national tennis championship three years running.', 'Richie reads a book. He wears a headband and dark glasses.' ),
		array( '/hNmTvFmrsk3zU44UmB2jpOtbXik.jpg 1422 800', 'The style is not wallpaper over the grief.', 'Richie looks into a mirror in blue light. White foam covers half of his face.' ),
		array( '/jq7PKqBDeGHVrYWStb6dyF7R759.jpg 1424 800', '“I always wanted to be a Tenenbaum.”', 'Eli sits on a sofa below a large painting.' ),
		array( '/4vgbYu3d4EAjJyRFJVjy790PEpu.jpg 1422 800', 'She is the movie’s deepest wound and its thinnest file', 'Margot holds a pink phone and a cigarette. Zebras jump across the red wall behind her.' ),
	),
	// Miami Vice (2006)
	100050 => array(
		array( '/90X0i7KUQKjg8lbVqOmR8lRRCLR.jpg 2840 1598', 'Video sees into the dark.', 'Crockett and Tubbs stand high above the lights of the city at night.' ),
		array( '/gDsEdaatackoAuL9R0OlXFlsOJk.jpg 1920 1080', 'he asks about mojitos, she says she knows a place, and the place is Cuba.', 'A boat crosses a wide blue sea.' ),
		array( '/oBoFslvtB7zeIB1eFvXkcKbrpgz.jpg 1284 722', 'The job is what remains.', 'Crockett stands alone at a harbor in the blue evening light.' ),
	),
	// The Avengers (2012)
	100051 => array(
		array( '/mdGuxOb73knoIiOWjRIpnJQAHJv.jpg 2080 1170', 'it refuses to cut.', 'Iron Man sends a beam of light at the shield of Captain America. Enemy soldiers attack from both sides.' ),
		array( '/oGFyItchmAiQiMxQbm0VusCCwnP.jpg 2080 1170', 'And the performance peaks the moment the jokes stop.', 'Iron Man in flight. His mask fills the picture.' ),
		array( '/8jeoGCUmnw2rFRdDuOaDA9UIfqU.jpg 2080 1170', 'He blocks action like dialogue.', 'The Hulk stands between the other Avengers in a broken street.' ),
	),
	// The Evil Dead (1981)
	100052 => array(
		array( '/c4HNSDObfQtYW9rm0mNaTbv4qXY.jpg 3840 2160', 'A dead man’s voice reads a passage from a book bound in human skin', 'An old book lies open. It shows a drawing of a skull with red rays.' ),
		array( '/4cHTQzwnPYHWxlx52iPC4CV2IPr.jpg 1920 1080', 'The Deadites do not simply attack.', 'A woman in white sits in a doorway and grins. Her eyes are white.' ),
		array( '/r5PKTMxvonvJ5VLt23kx85dTkTi.jpg 1920 1080', 'that a horror movie should be an ordeal, not an entertainment.', 'Ash in a dark room, tired and dirty.' ),
	),
	// Captain Marvel (2019)
	100054 => array(
		array( '/jCWeZSdlPgTDhJ8Io4shMHcuPz8.jpg 1525 858', 'That the thing which makes her dangerous is the thing she must suppress.', 'Carol’s eyes shine with white light.' ),
		array( '/2k68Rso1XmNusg0Pfb8ZMIOJg6D.jpg 1600 900', 'A hunted people who can look like anyone, fleeing an empire that calls them infiltrators.', 'Five soldiers of the empire walk through a large hall. Two others wait for them.' ),
		array( '/de00IrlEgDRyxezDrii8UhDiHvv.jpg 1920 1080', 'The 1990s setting decorates all of this and feeds none of it.', 'Carol stands in front of a video store at night.' ),
	),
	// Catch Me If You Can (2002)
	100055 => array(
		array( '/kqT2GrcozUhB5JCgp4vYl3QkrFp.jpg 3691 2076', 'the other team cannot stop staring at the pinstripes.', 'Young Frank sits at a dinner table and listens.' ),
		array( '/dOTIfkLfNx1N1Ae32meWRVwZ2f8.jpg 3692 2076', 'Every escape is a door closing on another version of family;', 'Frank sits at the dinner table of a family. Everybody looks at him.' ),
		array( '/coUZ8TU5mSucnmXZpqZ3x3HmhyJ.jpg 1329 748', 'nobody is chasing you.', 'Frank stands in a white airport hall with a case in his hand. Carl waits at the other end.' ),
	),
	// Blood Simple (1984)
	100056 => array(
		array( '/r5JVQBakLoAbFYPSpbFogwTz1kx.jpg 1600 900', 'He digs the hole anyway.', 'A white car stands in a large plowed field in violet light.' ),
		array( '/1X8ZIXh3Zwmrli5UIaQQlRkRfK2.jpg 1702 957', 'People die here the way amateurs would actually make them die:', 'A man lies back in his chair behind a desk at night. His face is pale.' ),
		array( '/f0t4MFD8akV3iarbeyNdm6rqZSU.jpg 1792 1008', 'a wide-eyed grit that never tips into either victim or femme fatale', 'Abby sits beside a window in blue light and looks to the side.' ),
	),
	// Doctor Sleep (2019)
	100057 => array(
		array( '/A1lvRqwbLz0PIs5QyivFVzCarc6.jpg 1920 1080', 'Doctor Sleep is a film about inheriting a haunted place somebody else built.', 'A boy rides over an orange carpet in a long hotel hallway.' ),
		array( '/gKUHNrgymzJjdtQtFLpL7iYfZQ8.jpg 1291 727', 'Some inheritances you contain.', 'Danny sits at a bar in golden light. The bartender stands in front of him.' ),
	),
	// Good Time (2017)
	100058 => array(
		array( '/f4OZXPszU24dteFtuA8vfXjPZcL.jpg 2000 1125', 'You want someone to save him from this room.', 'Nick looks down. Light falls on his face.' ),
		array( '/gM3eafrR7aBye4nWPOjbgYSjPaa.jpg 1524 857', 'The Safdies shoot the night as a neon fever', 'A man sits on the ground at night, in front of the red and green lights of a ride.' ),
		array( '/96Fw0SbCrFJQQQ7dKHc2CHV0eEc.jpg 2000 1125', 'Is it the one Nick would choose?', 'Nick stands in front of a green wall.' ),
	),
	// The Master (2012)
	100059 => array(
		array( '/xE7DvpyOc3DsbtxoomnJzfirbF3.jpg 2729 1535', 'Freddie Quell will drink anything that burns.', 'Freddie runs away across a dark field. Three men run after him.' ),
		array( '/16ng1r0CMhMtwE6u6Io96iML5PW.jpg 1920 1080', 'Below decks, one lamp, informal processing.', 'Dodd and Freddie smoke at a dark table.' ),
		array( '/oiWfU19insFrNQ2UZxB6jKSXk6H.jpg 2723 1532', 'a man on an empty beach with his arm around the sand.', 'Freddie lies beside a woman made of sand.' ),
	),
	// Spider-Man (2002)
	100060 => array(
		array( '/zp33lkXqcZWyr7iMxzt3lNDtcPv.jpg 1848 1040', 'webs misfiring, walls climbed badly, the cafeteria tray caught in one impossible sweep.', 'Peter climbs up a brick wall with his bare hands.' ),
		array( '/tkzXFR4GO4wlxNLdEMux5isNoEp.jpg 1842 1036', 'Willem Dafoe understood the assignment better than anyone in the production.', 'The Green Goblin in his metal mask, ready to attack.' ),
	),
	// The Devil Wears Prada (2006)
	100061 => array(
		array( '/y0j4Z4zEkLKRDUIZyl4q0Rzu1Km.jpg 2080 1170', 'leaning in is already surrender', 'Miranda Priestly sits at her desk with a newspaper and waits.' ),
		array( '/nsqf2nNiKXKcebSudtlUsFTnjpx.jpg 2000 1125', 'After the makeover, the spine straightens, the stride sharpens, the chin lifts.', 'Andy talks on a phone in a busy street.' ),
		array( '/ocY117pqD0xrizR6WmOCWJrt3J6.jpg 2000 1125', 'when Andy walks into the office head to toe in Chanel', 'Emily and a colleague with glasses stare. Emily’s mouth is open.' ),
		array( '/cySwI07u6t79w1TWisxx6p2J9CD.jpg 2080 1170', 'It is Miranda at her most cruel and Miranda at her most correct.', 'Miranda stands in a gold jacket. A man in a dark coat stands behind her.' ),
	),
	// Evil Dead II (1987)
	100062 => array(
		array( '/j1CqN4ypo3lFJJA5C7mYJzBaXoL.jpg 3840 2160', 'And Ash, with nothing left to lose, throws his head back and laughs with them.', 'Ash laughs with wide eyes. Blood and dirt cover his face.' ),
		array( '/5ZvsQbFS7rUsjoP3Zs5iqxc3RFO.jpg 2820 1586', 'He is scar tissue with a catchphrase.', 'Ash kneels beside a lamp in the broken cabin. Blood runs down his face.' ),
		array( '/iYEeZVzK74EWRyjioC0QRlhdqUI.jpg 3516 1978', 'The cabin laughs.', 'The cabin stands in blue fog. A twisted tree stands in front of it.' ),
	),
	// Marriage Story (2019)
	100063 => array(
		array( '/zWiBLuPYiftYScMPE44X9i7kn8j.jpg 3591 2021', 'he cries at movies, he never looks embarrassing, he is a father who actually plays.', 'Nicole, Charlie and their son lie close together on a bed.' ),
		array( '/xBQRpdwDBZzx9LH8UTT5BDsYeD8.jpg 1395 785', 'the story of a marriage told standing up, pacing, half-laughing at the wrong moments', 'Nicole talks in the office of her lawyer. Her eyes are red.' ),
		array( '/e7588DC8TEFreGaBJuy6ZgyCyTM.jpg 1765 993', 'The centerpiece earns its legend.', 'Charlie kneels on the floor of an empty, white living room. Nicole holds his head.' ),
	),
	// Guardians of the Galaxy Vol. 2 (2017)
	100064 => array(
		array( '/8sbCa7ziMXY9YhfNZ2xvlBAjyR.jpg 2848 1602', 'Sit with what that choice is saying.', 'Baby Groot dances beside a music player. Red and gold lights burst behind him.' ),
		array( '/uPF8Rg9MFPzbPGXDH1sjjkPVCLw.jpg 3840 2160', 'the attention that looks like love and works like appraisal', 'Ego shows his guests a garden with waterfalls from a white platform.' ),
		array( '/5Y7cF1VfeIQwhquEgwMnNCvlv6o.jpg 3840 2160', 'The arrow rampage through the fleet is a thrill, but the funeral is the payoff:', 'Four of the Guardians look at colored lights in the sky.' ),
		array( '/A1qGr9HO4osbzHrgssfhtuTubq5.jpg 2848 1602', 'The Sovereign subplot is filler with a gold paint job:', 'The Guardians stand in the golden hall of the Sovereign. Gold people watch them.' ),
	),
	// Iron Man 3 (2013)
	100065 => array(
		array( '/bcSQoSa12kH5J8aw7LzHFj3HZfo.jpg 2845 1600', 'The breath goes short.', 'Tony’s face inside the helmet, in blue light.' ),
		array( '/es0DRhXlXEE4riwwWWHrOTGuz3X.jpg 2845 1600', 'Then the twist.', 'The Mandarin sits in a leather chair and holds a can of beer.' ),
		array( '/vfgv3K9xjfDhjKSEwvOH7Mnpn9z.jpg 2845 1600', 'And then the ending breaks faith with everything the movie spent two hours proving.', 'Fire breaks into a hall full of armor.' ),
	),
	// Dogville (2003)
	100066 => array(
		array( '/mJRrIUZKydKULC4BljBvJq2BMJP.jpg 3028 1703', 'Dogville has no walls.', 'A dark stage with a tree and one window. One woman stands, and another one sits in a chair.' ),
		array( '/7ADQMu1vrsvzbyNSuuUEjdtQPsk.jpg 1431 804', 'the walls were never load-bearing.', 'The whole town stands on a bare floor in front of Grace.' ),
		array( '/k5qiom0N6Nm5qW1stFBX6CBM8Cp.jpg 1280 720', 'a father telling his daughter that her mercy is a form of contempt.', 'Grace sits beside her father in a car at night.' ),
	),
	// Raising Arizona (1987)
	100067 => array(
		array( '/dpxxN7OMWtrXyfkknsNVQCo0Jaw.jpg 1280 720', 'Turn to the right.', 'H.I. holds a prison sign in front of a wall with lines.' ),
		array( '/6VeMeGDmrtJyeMJicc01t8Ka8k7.jpg 1838 1034', 'Grand feeling in busted circumstances, and not one drop of condescension anywhere in the mix.', 'H.I., Ed and the baby sit close together on a sofa.' ),
		array( '/9diCvwuJgx8K8MnwTZERpHieaRp.jpg 1536 864', 'The picture’s one real shortage is Ed herself.', 'Ed looks straight ahead in her police uniform.' ),
	),
	// Knocked Up (2007)
	100068 => array(
		array( '/ig7qpRWqtv4V0ktjOPMvoPlOwl0.jpg 1467 825', 'eight weeks later the phone rings and the species reorganizes itself around him.', 'A hand holds a phone. Its small screen shows a photo of Ben and Alison.' ),
		array( '/1RCrsFs87PVImaDeuppzDEo067f.jpg 1435 807', 'All of it adds up to a comedy that stops decorating the story and starts proving it.', 'Two people sit on a floor full of books and papers. A third one stands behind them.' ),
		array( '/xHNjxBk2BZ0sNzxXxPu2iO87qS7.jpg 1479 832', 'Her Debbie is not a shrew with a point.', 'Alison and Debbie sit in the front of a car. A girl sits behind them.' ),
	),
	// Midsommar (2019)
	100069 => array(
		array( '/1hH6Dl86Uwl4R2sFsrpwSITiKzu.jpg 1451 816', 'And Jack Reynor deserves real credit for making Christian precisely, unforgivably ordinary.', 'Five friends sit on a green hill in the sun. Christian turns his back to the others.' ),
		array( '/3bW2FPrCfnJ23jVMOsafCiQDlyQ.jpg 3840 2160', 'The commune is a predator that hunts with empathy.', 'Dani cries. The women around her cry with her.' ),
	),
	// Parasite (2019)
	100070 => array(
		array( '/4kGkU6feaU8L46c7AtiCl2KIgga.jpg 1422 800', 'The Kims are gifted, funny, and genuinely fraudulent.', 'Ki-jung raises a hand and talks to her brother beside a gray wall.' ),
		array( '/xFujHpFNaB6PvLq6qwzrFRaLiL8.jpg 1920 1080', 'The Kim apartment gets one window at ankle height, positioned to catch a urinating drunk.', 'The low window of a dark basement room at night. White flakes fall on the street outside.' ),
		array( '/xRm1g7ZSkyGKXOxRFqSdoEODD9N.jpg 1920 1080', 'The parasite of the title was never one family or the other.', 'The Kims eat and drink at the large table of the rich family.' ),
	),
	// Darkman (1990)
	100071 => array(
		array( '/zUNDbPfCmPY2ahHodAEUBQaMtdE.jpg 3840 2160', 'it dissolves in light after ninety-nine minutes.', 'An artificial hand stands in white smoke.' ),
		array( '/wOctZjJQWpNSzyyzHMAI8HrXenX.jpg 3840 2160', 'It is ridiculous and it is precise at the same time, which is the whole Raimi trick:', 'The face of Westlake at a fair, very close and tilted.' ),
		array( '/nd15s5ypZFi2pkcIYbj5Kaou9Vg.jpg 1280 720', 'You do not wear the mask to save the city.', 'Darkman in bandages and a black hat. A fire burns behind him.' ),
	),
	// Thor: The Dark World (2013)
	100072 => array(
		array( '/lYPyEqMQLgB4jXMYPaQ552jUqA2.jpg 2765 1555', 'the picture is competently blocked, professionally paced, handsomely gray.', 'A dark ship rises out of the gray clouds.' ),
		array( '/flywUGEf6XwwcMG0hanHC4mAuJF.jpg 1419 798', 'There was a movie in here about a god learning what loss is.', 'Loki and Thor stand under dark clouds.' ),
		array( '/k2picNwf9ZPTLiVqL9P7B2jlCg1.jpg 1419 798', 'Everyone else is furniture with a salary.', 'Thor and Jane stand in the dark beside a small fire.' ),
	),
	// Phantom Thread (2017)
	100073 => array(
		array( '/pIfAp8gKBE5HJoEiiXHukMhfYAw.jpg 1280 720', 'She has his number before the eggs hit the pan.', 'Two hands hold the ticket of a breakfast order. On it stands the name Alma.' ),
		array( '/4SaibMAGSEh5R7vYeUvbGgSDdzr.jpg 1920 1080', 'A career of volcanic men closes on the quietest tyrant he ever built', 'Reynolds Woodcock looks up beside a candle.' ),
		array( '/qSQPg09nzMI79HinDrBX81pVL1h.jpg 1842 1036', 'the war and the tenderness are the same climate', 'Reynolds and Alma look at each other across a dinner table. A red lamp hangs above it.' ),
		array( '/hQEG1OhQWohP0Rle0CeaZ8YJ1sq.jpg 3698 2080', 'Every wedding already contains this film’s whole plot.', 'A white wedding dress stands beside a sofa. A man bends over somebody who sleeps there.' ),
	),
	// Lost in Translation (2003)
	100074 => array(
		array( '/xGtli6ARnQozEUvB78BiHsmUl6g.jpg 1844 1037', 'Each of them is invisible to the person they came with and perfectly legible to a stranger.', 'Bob sits alone at a breakfast table beside a high window.' ),
		array( '/oL8qiU01BNEKVqPbE1ZCQEMXzuE.jpg 3839 2160', 'The hinge is the karaoke box.', 'Charlotte sits in a dark corridor in a pink wig.' ),
		array( '/dxYOrneBX4efqWipntw8ypCM6Vo.jpg 1844 1037', 'two decades of imitators learned the shallow focus, the neon bokeh', 'Neon signs in blue, red and green shine on the towers of Tokyo at night.' ),
	),
	// Michael Clayton (2007)
	100075 => array(
		array( '/4wPfbuzDCMzh3ipQjQwAOgRv6mB.jpg 1600 900', '“I am Shiva, the god of death.”', 'Arthur stands in Times Square at night. Bright screens shine behind him.' ),
		array( '/zkMlNLMCqjgdsakFyN0M9vC8CVC.jpg 2244 1262', 'When she finally authorizes a murder she cannot even say the word;', 'Karen lifts one arm in a restroom. Her blouse is wet with sweat.' ),
		array( '/iuKUqEnz3cc6MoQIyUCablZwd8W.jpg 1920 1080', 'I’m the guy you buy.”', 'Clayton sits in a dark office with one hand at his mouth.' ),
	),
	// Spider-Man: Far From Home (2019)
	100076 => array(
		array( '/8KQtqVv4cyMNQBBia6EV2FR1X9n.jpg 3840 2160', 'A hero is born in an afternoon.', 'Mysterio in a green cape and a round glass helmet. Smoke flies around him.' ),
		array( '/ak8UE8hWt44DA6PEDPseyqn0UIh.jpg 3840 2160', 'Its first villain of the new era is a man whose power is making audiences feel real things about rendered images.', 'A picture of fire and light turns in a dark room. Peter stands in front of it.' ),
		array( '/7JjI4Chl89BOSdQYIcK0uLRWcdF.jpg 3840 2160', 'When every image lies, the spider-sense is the last honest witness.', 'Spider-Man falls through a dark, green space full of threads.' ),
	),
	// Miller’s Crossing (1990)
	100077 => array(
		array( '/wfAwS47xP1xe9NPPzt1KF6dkeHE.jpg 1280 720', 'Everybody in this town talks a code out loud.', 'Tom speaks with a policeman on a street at night.' ),
		array( '/cDdwRLuBD2dVhLHwEupEJRpDso.jpg 1280 720', 'He dreams about it and makes the mistake of telling Verna', 'Verna puts on lipstick in front of a round mirror. Tom sits behind her in a pink room.' ),
		array( '/qMfJPDviH3AVbZ8FMmcpdqxkj6n.jpg 1600 900', 'what it left him holding was the hat.', 'A black hat lies on the ground of a forest.' ),
	),
	// Captain America: The Winter Soldier (2014)
	100078 => array(
		array( '/vYiD7NW4efyNmnz6x64oWQnBxVJ.jpg 3840 2160', 'Nobody says a word out of place, but the camera keeps counting heads', 'Rogers stands in an elevator with his shield on his back. Men in dark clothes stand around him.' ),
		array( '/t9k0PHTVHSJyaPbziJRYnwkinb1.jpg 1280 720', 'builds a fractured person out of pure physical behavior:', 'The Winter Soldier sits in a green room between machines. His left arm is metal.' ),
		array( '/hBlkJuDkx2mFhrGlQSSDjQVEArb.jpg 2844 1600', 'After ninety minutes of Condor, the last act turns into the usual weather', 'Captain America falls through the air below a burning ship.' ),
	),
	// Collateral (2004)
	100079 => array(
		array( '/biqGOQfNbhdrzQETveTrMTeTwoN.jpg 2260 1272', 'The night locks the two of them in one car and makes each man the other’s verdict.', 'A red taxi with bright headlights in the night traffic.' ),
		array( '/ip63Kv0caxJUqe8JUPqsS9Fo7VE.jpg 2260 1272', 'efficiency with no adrenaline in it, violence done as clerical work.', 'Vincent sits in the dark car. The lights of the city are behind him.' ),
		array( '/qTmHiWp1CV0SMmAyf2M1ipDopuB.jpg 2260 1272', 'a guy gets on the subway and dies, think anybody will notice?', 'Two people stand in the open door of a train at night.' ),
	),
	// Spider-Man: Homecoming (2017)
	100080 => array(
		array( '/8fmquJ4bFD6bNMccliF5j7YpnGs.jpg 3840 2160', 'The sharpest thing in the performance is the eagerness.', 'Peter lies on a roof in his suit and a yellow school jacket.' ),
		array( '/jPHEdzMoeb1cHezdp7qdiAucA5J.jpg 3840 2160', '“If you’re nothing without this suit, then you shouldn’t have it.”', 'Peter sits on a roof above the city. Iron Man hangs in the air beside him.' ),
		array( '/mvRCRmY0H1yYIieHRe7ZCPRvwMC.jpg 3840 2160', 'Its emotional stakes come down to whether a fifteen-year-old will choose a dance or a duty', 'Peter sits in a classroom and rests his head on the back of a chair.' ),
	),
	// No Country for Old Men (2007)
	100081 => array(
		array( '/5fybAoPdXQyWYhvFzylvZqoSrTO.jpg 3840 2160', 'trucks, bodies, a dying man asking for water, and a satchel with two million dollars in it.', 'Moss stands between two empty trucks in the desert.' ),
		array( '/nPTpNLmhQaStYcbgumh4TsUvxyO.jpg 1446 813', 'There is no score for nearly the whole picture, or none you can catch working;', 'Chigurh walks over a floor in his socks.' ),
		array( '/p1nCfonnFIOcqbquh3HIHg3Psup.jpg 3840 2160', 'the memory of somebody who used to carry the fire, and the cold certainty of the title.', 'The last light of the day above a dark plain.' ),
	),
	// Uncut Gems (2019)
	100082 => array(
		array( '/oastliRWPGiD0fHrDtUGJH71fm6.jpg 3840 2160', 'The opal is his way out.', 'Blue and gold colors shine deep inside the opal.' ),
		array( '/bSuT2OaMYu5uYRaemcrNXaYWjly.jpg 1430 804', 'Gold chains on velvet trays.', 'Two big glass eyes in a gold toy, set with blue stones.' ),
		array( '/maStsMnjwo0H6sYcTK0rb1A4qhY.jpg 2310 1300', 'The parlay hits.', 'Howard leans out of a window and shouts.' ),
	),
	// Barton Fink (1991)
	100083 => array(
		array( '/ca6EA3xOLKkz6HOzOG0zZjv0c0U.jpg 1600 900', 'I could tell you stories.', 'Charlie sits on a hotel bed and looks at Barton.' ),
		array( '/esHiWlRHtUXxj8jhbtoWJFOATu5.jpg 2048 1153', 'Nobody at Capitol Pictures writes anything.', 'Crumpled paper lies around a typewriter.' ),
		array( '/wlkK5sqvnHUjcfQ5ttWMZPCwiiX.jpg 1831 1030', 'He ends as a tourist in a postcard, holding a box full of everything he never asked about.', 'Barton sits on a beach beside a box. A woman in a swimsuit looks at the sea.' ),
	),
	// Ex Machina (2014)
	100084 => array(
		array( '/kGO3prcZ5Vso8df1YAOt1ZiYrJw.jpg 1429 804', 'It is a trap with a week-long fuse.', 'Ava sits alone on a block in red light.' ),
		array( '/7hjzvbGOQbfnP3IIDQHI3g12g7h.jpg 1429 804', 'technology visible, humanity suspect, the eye never allowed to settle.', 'Ava kneels on the floor in a dark room. Caleb sits behind a wall of glass.' ),
		array( '/ryJiHTcE5GdUKzCAMI58Go5lzxf.jpg 1429 804', 'The house does half the acting.', 'A person stands in a dark room, in front of a large window with green trees behind it.' ),
		array( '/v3d6IxaSs6JieCRHPH9P3136hMM.jpg 1429 804', 'Nathan is Pygmalion with a server farm.', 'Nathan looks down through his glasses. Caleb sits beside him.' ),
	),
	// The Florida Project (2017)
	100085 => array(
		array( '/svsmaXIYrp5wPmXIV3lkkk7d6mC.jpg 1920 1080', 'She laughs with all her teeth.', 'Moonee and two friends eat ice cream under a blue sky.' ),
		array( '/4VMU1ZCWGSETfqWQL7flq47IymJ.jpg 1300 730', 'He chases wandering cranes off the walkway.', 'Bobby stands in front of three cranes.' ),
		array( '/97G5Um3CXnbuNhEw4crwmu05PYm.jpg 1429 804', 'purples and pinks engineered to sell fantasy', 'A man lights a cigarette on a balcony of the purple motel at night.' ),
		array( '/xIevrEwzs4zXsLqzqe00cQCVPAw.jpg 2126 1196', 'Joy as resistance, consequence as gravity.', 'Sparks fly on a parking lot, seen from above.' ),
	),
	// Spider-Man 2 (2004)
	100086 => array(
		array( '/bQtSTgtG4VAsvJDXuMrKF8Wp0iA.jpg 1920 1080', 'He cannot make rent on a room roughly the size of his own guilt.', 'Peter stands in a laundromat and looks down.' ),
		array( '/nOetXclpPc07dG3h1s7WxpGhVYY.jpg 1281 720', 'The passengers catch him.', 'Many hands carry Spider-Man through a train. His mask is gone.' ),
	),
	// Spider-Man 3 (2007)
	100087 => array(
		array( '/uKNT3nHp0qCw9RbNpKj5OeXkeHS.jpg 1280 720', 'a pile of sand trying to become a man.', 'A man of sand looks at his own hand.' ),
		array( '/oxI6KkZi7dp0GVbXhufPnmooIC0.jpg 1426 802', 'A franchise founded on the sentence Peter caused this simply uncauses it', 'A tear runs down the face of Peter.' ),
		array( '/fRf9tRud5mFbi3trkDPEVHipdYS.jpg 3661 2057', 'Topher Grace works hard at a Venom the director’s disinterest has already starved;', 'Venom opens a mouth full of long teeth.' ),
	),
	// Army of Darkness (1992)
	100088 => array(
		array( '/u8BowdWYq2pJAgLXzeTdCm2jnbq.jpg 3840 2160', 'He calls the locals primitives.', 'Ash lifts a gun with his dirty hand. A crowd of villagers looks at him.' ),
		array( '/aWR0B3tXYOvJRG6e5A31jXWSLk2.jpg 3840 2160', 'Now it works by multiplication.', 'Skeletons in armor stand in a graveyard at night.' ),
		array( '/1Iei8qcGwCrI8sgSIifS7KcSkPn.jpg 3840 2160', 'Hail to the king, sure.', 'Ash stands on a counter in the store and lifts his gun.' ),
	),
	// Us (2019)
	100089 => array(
		array( '/uOCFFGcuB7ClLksw3wadXZqW3M7.jpg 3840 2160', 'So when the Tethered come up the stairs, calling it an invasion gets it backwards.', 'Four people stand hand in hand on a dark driveway. A lamp burns behind them.' ),
		array( '/tD8uuhQYf2oDoMHfkyrMT59sIUT.jpg 3840 2160', 'she is playing two complete human beings, and neither one is a trick.', 'Red holds her face in both hands.' ),
		array( '/3CG9NNQyvlfspUx8XuRFtwqXcJP.jpg 1920 1080', 'a mirror held up to a country that keeps insisting the reflection is someone else', 'A long line of people stands hand in hand along a beach.' ),
	),
	// The Ladykillers (2004)
	100090 => array(
		array( '/u39VJc6UGm6IFgTK8ksdQALw4eL.jpg 1280 720', 'His actual business is downstairs:', 'A man in a pink shirt holds up a stick in a dark cellar.' ),
	),
	// Guardians of the Galaxy (2014)
	100091 => array(
		array( '/rK8japlEgmViIWMXhoo7Z2ZGUMy.jpg 1422 800', 'The Awesome Mix is the smartest structural idea in the picture, and the least cynical one.', 'Quill sits alone in his ship and looks at a small device in his hands.' ),
		array( '/bL8wBfxMDzrUdw5dF6RcCGkxzZ8.jpg 3840 2160', 'The deepest work in the film comes out of a computer-generated raccoon.', 'Rocket sits at a table between Gamora and Quill.' ),
		array( '/s1xlFtjtmNgojWUT6U3Hktv1RfX.jpg 2832 1593', 'And when the payoff comes, it is not the explosion.', 'Quill throws himself at Ronan in purple light.' ),
	),
	// Thor: Ragnarok (2017)
	100092 => array(
		array( '/3MdeG644fUfGAKUMaC28JUQ35E9.jpg 2844 1600', 'Chris Hemsworth is funny.', 'Thor and Loki stand in an elevator and look at each other.' ),
		array( '/6YozDnrA2fXdIbB5nWDFHtB5ZY6.jpg 3840 2160', 'As pure entertainment, the movie is close to irresistible.', 'Thor and the Hulk jump at each other in a full arena.' ),
		array( '/rJ2QIl5pSymXBxvelxa83upQLvn.jpg 2015 1134', 'Now the cost, stated as fairly as I can.', 'A flash of lightning falls on the bridge of Asgard.' ),
	),
	// Burn After Reading (2008)
	100093 => array(
		array( '/tzdHE1QnQDY9Mab1viYLzLUhVFC.jpg 1920 1080', 'I thought you might be worried.', 'Chad holds a phone in a kitchen and lifts one arm.' ),
		array( '/1gvIHaG6gQKhH4GLlu79ZmTdonY.jpg 2048 1152', 'The Coens shoot the funniest character in the movie mid-smile, on purpose.', 'Chad smiles in a dark closet.' ),
		array( '/cfiew34kz7KDYIE116MK9C8AdIq.jpg 1524 855', 'the middle stretch coasts on repeating Harry’s tics until they thin.', 'Linda sits in a dark bar and smiles.' ),
	),
	// A Quiet Place Part II (2020)
	100094 => array(
		array( '/gxMxXljIM5doLDguZedsFvde9ZS.jpg 1356 763', 'They stand still and watch, because a thing that big has to be a show.', 'A boy in a baseball helmet looks up. Something burns in the bright sky.' ),
		array( '/1EwOLz2cRzaWEPhMUIvO1glXz2g.jpg 1425 802', 'The marina detour shows what he is being converted from:', 'A man holds a lamp in the dark. A girl stands behind him.' ),
		array( '/y20Xmg6oZcEX5vT5hrQu8XFmdcw.jpg 1380 776', 'The world stays broken.', 'One man sits beside a fire on a platform, high above the trees.' ),
	),
	// Short Cuts (1993)
	100095 => array(
		array( '/fNqAWzShPI9l262NE07af4J1Skm.jpg 2560 1440', 'It is isolation rendered as sound', 'A cellist plays at home with her eyes closed.' ),
		array( '/hrm2Sg9QuxZ4AsN6dSQPmDOUQfy.jpg 2560 1440', 'Julianne Moore goes further.', 'Marian and her husband stand beside a canvas in her studio. Nobody looks at the other.' ),
		array( '/dDv0rNDB4fh6qWLvRQsgKNOJRuk.jpg 1451 816', 'Connection, when it finally comes, is a tremor.', 'Four friends around a grill, each with a slice of orange in the mouth.' ),
	),
	// A Quiet Place (2018)
	100096 => array(
		array( '/p8W6CwtCwDO1Rtr6a0XrgFWUtJl.jpg 1280 720', 'leaf rustle, wood creak, breath.', 'Evelyn lies in a bathtub and listens.' ),
		array( '/wpB9YQivH6VayJdQV3SVkBDSwwz.jpg 1280 720', 'Survival is still counted out in heartbeats and held breath', 'Evelyn cries without a sound in the bathtub.' ),
	),
	// The Life Aquatic (2004)
	100097 => array(
		array( '/sWusTkvGLTRzwCEOMrjpZRMLEnM.jpg 1455 819', 'Every compartment is visible at once and nobody inside them can reach anybody one wall away.', 'The crew stands on the upper deck of the ship in light blue clothes.' ),
		array( '/cxaRACeBIICc7sKauHEM9PPHezt.jpg 1455 819', 'Every texture does double duty.', 'A small submarine moves through red and green plants on the floor of the sea.' ),
		array( '/4K7U4zickzhsBhWnxMchaq7EjZa.jpg 1455 819', '“This is an adventure.”', 'Zissou carries a boy on his shoulders. A crowd walks behind them.' ),
	),
	// The Grand Budapest Hotel (2014)
	100098 => array(
		array( '/1I0hhNG5KFvAEOMw21f4nr7Kgsi.jpg 1920 1080', 'The black uniforms, the ZZ insignia, the checkpoints:', 'A striped guard house in a blue field of snow.' ),
		array( '/aeNNnS1WeN9gkr7Zaatkus7Z83G.jpg 1920 1080', 'Breakfast served correctly, on trays, in defiance of the collapse of nations.', 'White tables stand in rows in a huge dining hall. A painted mountain hangs behind them.' ),
		array( '/vw7LwVlK95uj2Br88AvdJ9sLP91.jpg 1360 765', 'The reservation worth keeping is Agatha.', 'The face of Agatha in front of soft, colored lights.' ),
	),
	// Iron Man (2008)
	100099 => array(
		array( '/3TMVbPs3aatmUwYqWktb5Qaqi5r.jpg 1422 800', 'Watch what that buys in the first act.', 'Tony Stark drinks from a glass in front of white mountains. Soldiers stand behind him.' ),
		array( '/uX1XBx5r7FJPuyWvRTURx6zH8NX.jpg 1422 800', 'Hesitations, interruptions, two people circling an attraction neither one will name.', 'Pepper stands in a bright room above the sea and smiles.' ),
		array( '/tbaUJVDIDFR1Q71tZ7CFAC4mCH9.jpg 1422 800', 'The Malibu workshop is warm and contained.', 'Tony tests the red glove of his armor. A white light shines in its palm.' ),
	),
	// The Father (2020)
	100100 => array(
		array( '/1Rzmn8pd1hQcTB1WTjTtvlCc5tU.jpg 1430 804', 'The triumph curdles.', 'Anthony turns around, afraid. The room behind him is cold and blue.' ),
		array( '/8Wl93ljy2Cqom7fTCL7msROMTA4.jpg 1636 920', 'The nurse’s kindness is ordinary, professional, and nowhere near enough', 'Anthony leans his head on the shoulder of a nurse.' ),
		array( '/yvjBftyFC5yd2wHdDltcfNPflqG.jpg 1430 804', 'He remains, frightened and present, in a room that will not stay still.', 'Anthony sits in a dark room and looks to the side.' ),
	),
	// Fargo (1996)
	100101 => array(
		array( '/vLhRkMOjdRIA6tdcQrGr8jyvtkf.jpg 3840 2160', 'They ride in the same car, the whole way.', 'One car drives through a white, empty landscape.' ),
		array( '/iQbnudkJYO6idijMSoatSPmfjek.jpg 1920 1080', 'This is why the film can skewer small-town life without once sneering at it.', 'Marge in her fur hat, behind the wheel of a police car.' ),
		array( '/lEoLYXbQGtBL3LSFOhTtsmzCLui.jpg 3691 2076', 'Roger Deakins shoots the flatlands as white paper with the horizon erased', 'A white parking lot, seen from above. One small man walks to the only car.' ),
	),
	// A History of Violence (2005)
	100102 => array(
		array( '/90F5amHhIHKqUP4837am7n042Ak.jpg 1841 1035', 'Two men grumble about checkout times and water for the road.', 'A man leans back in a blue open car in front of a motel.' ),
		array( '/cnaVaZUfC7EfNKtzJ2wja6h2KV8.jpg 1845 1038', 'He moves faster than thought.', 'Tom aims a gun over the counter of his diner.' ),
		array( '/b78xepZWTL7WQNZgpVYakPcKDeU.jpg 1841 1035', 'Viggo Mortensen devastates precisely because he barely appears to be acting.', 'Tom looks straight ahead in a dark room. A man stands behind him.' ),
	),
	// Annihilation (2018)
	100103 => array(
		array( '/bitxBUHd6pejiLy9Rp8aSBYs39s.jpg 1424 801', 'Flowers of different species bloom from a single stem.', 'Yellow and blue flowers grow on one plant.' ),
		array( '/6wCnU95wGvkDA5LoClHGWahLFxx.jpg 2845 1600', '“Almost none of us commit suicide, and almost all of us self-destruct.”', 'Dr. Ventress and Lena stand in a field with rifles.' ),
		array( '/mwSSsYYwetJtTCTQl7uGp5KgopR.jpg 1424 801', 'Something survives and walks out.', 'A dark figure stands in a hole full of golden light.' ),
	),
	// The Incredible Hulk (2008)
	100104 => array(
		array( '/tjcqtzP7EbtVlaCLqD9KsBwRlSy.jpg 1450 816', 'Eyes always finding the exits.', 'Banner leans into the window of a truck in the jungle. The driver looks at him.' ),
		array( '/tJ2KPyhGSfPNDDwxAtJzFAVbNFF.jpg 3840 2160', 'Her Betty speaks almost entirely through proximity and silence.', 'The Hulk and Betty sit side by side in a cave. Rain falls outside.' ),
		array( '/2kPbsbVKMVn209Gme05jqnD4pkf.jpg 3840 2160', 'The problem is that the film does not flow into it.', 'Cars burn in a street at night. The Hulk stands in the dark at the left.' ),
	),
	// Belfast (2021)
	100105 => array(
		array( '/jZUE40mbdOWxaynVwfAj8rHGaVO.jpg 1280 720', 'She is arguing for a home that is no longer safe', 'Pa stands in a small yard. An older man waits behind him, and a woman looks out of a window.' ),
		array( '/tyNLkYZNiSGxjU6biOLnOhZiuhs.jpg 1871 1053', 'More than once the warmth tips over into sentiment a colder editor would have cut.', 'Pa stands in front of a line of policemen with helmets.' ),
	),
	// Ant-Man (2015)
	100106 => array(
		array( '/9RJTHv0GJ4oLapDVZa20qRmDTu1.jpg 1280 720', 'Sad little plastic clunk.', 'A toy train with a smiling face, seen from the height of its rails.' ),
		array( '/9z99YEpurZiLYbdBafrQgXL4Uth.jpg 2283 1284', 'an ordinary guy.', 'The manager of an ice cream shop smiles at Scott, who sits in front of him.' ),
		array( '/A3cgrixSHkPhatFGvVriqO8j50L.jpg 2160 1216', 'When the movie finds its own eyes, it looks down.', 'Ant-Man, as small as an insect, runs through an empty bathtub.' ),
	),
	// Drag Me to Hell (2009)
	100107 => array(
		array( '/7xNW3YSnaZSaIg0enqd6EiHHBUM.jpg 1395 784', 'You like her when an embalmed corpse pours out of an open grave onto her in the rain.', 'An open grave between old stone crosses at night, seen from above. Two hands hold a shovel out of the hole.' ),
		array( '/cbVA2e6ciuFE7jMs6ZEn0tCX1D4.jpg 1920 1080', 'The seance, the sacrifice, the offering, the gift:', 'A woman stands in heavy rain at night, covered with mud.' ),
	),
	// Ant-Man and the Wasp (2018)
	100108 => array(
		array( '/94msMeoXTpvUIMp0f3lDZrY7nFX.jpg 1406 790', 'skip the cosmic wreckage entirely, go smaller, go warmer, keep everything moving.', 'Ant-Man rides a flying ant over the water.' ),
		array( '/lj3RxOteLC9GLWKRMqWwRuMXYkF.jpg 1406 790', 'his problems are the size of a life.', 'Ant-Man stands in the sea as a giant. He holds a ferry with one hand.' ),
		array( '/7XcAv8vVKegYdY2BGCTEuDrCXG.jpg 1920 1080', 'Ghost is the same story wearing a villain’s mask.', 'Ghost stands in front of a tall window. A mask and a hood hide her face.' ),
	),
	// Avengers: Age of Ultron (2015)
	100109 => array(
		array( '/jUwmXKqnmAoJe9OHSiks4gZrEkq.jpg 1422 800', 'What you are watching is a movie at war with its own franchise', 'Tony, Thor and Captain America stand around a table in the dark. Nobody smiles.' ),
		array( '/kdJlx50ErE0VDfA5K4EXXWjDXaq.jpg 2560 1440', 'Ultron should be the scariest thing this franchise has ever built.', 'Ultron stands in a dark workshop beside two people.' ),
		array( '/r6QBp8Kjz7KTnrRAIuUImg3RjdJ.jpg 3840 2160', 'And Elizabeth Olsen’s Wanda plays power as affliction.', 'Wanda holds her hands around the head of Tony Stark.' ),
	),
	// Cache (2005)
	100110 => array(
		array( '/iWPhliNG0AJzNTC5CLueu4BzU8K.jpg 1920 1080', 'a stick figure coughing blood, a rooster with its neck opened.', 'A child’s drawing of a face. Red blood runs from its mouth.' ),
		array( '/4LxV0vYc5BeM8WAkYHM1uU1MkUX.jpg 1920 1080', 'It is his innocence, which he maintains the way other men maintain property.', 'Georges sits on a white sofa and looks at Anne.' ),
		array( '/5CmuxqxyHMRjuHDyx76wSu26wjw.jpg 1920 1080', 'The sender puzzle has no answer because the camera positions are impossible:', 'The street and the house of the Laurents, seen from the other side of the road.' ),
	),
	// Avengers: Infinity War (2018)
	100111 => array(
		array( '/odmM7QtethJokb33LNTjZKxglvY.jpg 1280 721', 'Wakanda gets a war movie.', 'A huge red robot suit runs over a field in Wakanda. Dirt flies up around it.' ),
		array( '/sbpTzyKkBedre1CjExJMNawEbHB.jpg 1401 788', 'plays Titan as the place everything since 2008 was always headed.', 'Tony Stark stands in his red armor on an orange planet. The Guardians stand beside him.' ),
		array( '/mRXHHFDcqZOjv73mYf8cP6IlTuq.jpg 1920 1080', 'To give Thanos a protagonist’s spine, the film puts half its cast on traffic duty.', 'Tony Stark stands in a broken street in New York and looks up.' ),
	),
	// Fantastic Mr. Fox (2009)
	100112 => array(
		array( '/jar44Lxwhhqu7wNA12AEOgvKsKR.jpg 1920 1080', 'a marriage, a nephew, an ego.', 'Mr. Fox in a white shirt and a tie reads a newspaper under a tree.' ),
		array( '/fCJUWYVP0wCk8d30Tx9ynRJHYCl.jpg 1837 1033', 'Two puppets. Glowing water. Dead quiet.', 'Mr. and Mrs. Fox face to face in front of a waterfall.' ),
		array( '/xIOIxViBdZHvcMUuIM1hjNsbyG.jpg 1900 1068', 'The wolf gets the horizon. Fox gets the aisle, the wife, the strange kid.', 'The animals dance in the aisle of a supermarket.' ),
	),
	// Sicario (2015)
	100113 => array(
		array( '/tXFf9Ohik42ojgMFQVyap9NmMbG.jpg 1422 800', 'The stated mission is disrupting the cartel.', 'Kate and Alejandro sit in the back of a car. She looks scared.' ),
		array( '/mGMDJTXkdAvCwM4pE6X1YJrfrQZ.jpg 2844 1600', 'And Benicio del Toro is the film’s gravity.', 'Alejandro stands in a dark room with golden lamps.' ),
		array( '/yIv6oVRyNNt09n6M3ky7DT10M4Z.jpg 1445 813', 'After that sentence, the phrase good guys never means the same thing again.', 'Soldiers stand on a hill at night, seen through a green night camera.' ),
		array( '/oL0Re1UCb2D1xb0lRscu5zsT7qL.jpg 1288 724', 'Kate’s irrelevance gets logged scene by scene', '2 small figures stand on a flat roof at dusk.' ),
	),
	// Doctor Strange in the Multiverse of Madness (2022)
	100114 => array(
		array( '/oTUD8Yzim9k3N2rwXUrzuPNCm9S.jpg 3200 1800', 'The canted angles are his.', 'Strange stands in a doorway in purple light. Two women stand behind him.' ),
		array( '/b7AcQwBfvJSuIUhQx5M8lE2eo8G.jpg 1429 804', 'The boldest choice in the picture has nothing to do with where the camera sits.', 'Wanda floats in front of a stone figure. Red light burns in her hands.' ),
	),
	// La Chimera (2023)
	100115 => array(
		array( '/vkodD4x96PxxXJO84uWav06UvHI.jpg 1920 1080', 'Theft as a way of grieving.', 'Men dig in the ground at night with small lamps.' ),
		array( '/7rT5tLZpUgZCdfurqw8aBz00D3e.jpg 1920 1080', 'The moral weather around Arthur is made of women.', 'An old woman in a wool hat looks to the side.' ),
		array( '/210V8lN8FL3F4dXjpvjZSlEKykD.jpg 1920 1080', 'these vessels and faces were how the dead spoke to their gods, and now they are lots.', 'A candle lights the white head of a statue in the dark.' ),
	),
	// Black Widow (2021)
	100116 => array(
		array( '/oEfbIcSL5oEgeIWg0bWVKC2KJsY.jpg 1408 792', 'None of it was real.', 'Natasha and Yelena lean their heads together and close their eyes.' ),
		array( '/ibnty8sCiVtnOJGOfJERwgE6wGq.jpg 1512 850', 'Johansson, saying goodbye, is better in the rooms than in the fights.', 'Natasha and Yelena sit at a table at night and drink beer.' ),
	),
	// Juror #2 (2024)
	100117 => array(
		array( '/4BES8yFw3OBaBLYS0Kg3gB79k6r.jpg 1389 781', 'There was no deer.', 'A yellow deer crossing sign at night.' ),
		array( '/7ktsPo1c1nyIP25p7X89y1TS07Y.jpg 1688 949', 'The jurors are trying, honestly trying.', 'A lawyer speaks in a full courtroom. The jury sits in front of her.' ),
	),
	// Maestro (2023)
	100118 => array(
		array( '/ntT83eeFh1jj4roblrJjR09VGxl.jpg 1442 811', 'The gestures are right. The vocal cadences are right.', 'Young Bernstein dances in front of a tall window, in black and white.' ),
		array( '/jSJFaSa9dWMIeg5gicALOje3Vyd.jpg 1442 811', 'absurdity and devastation sharing a single frame', 'Felicia and Lenny argue in a dark living room. A giant white balloon hangs outside the window.' ),
	),
	// Dune (2021)
	100119 => array(
		array( '/xS0g3s4blsiPmtpjjb7chFjI1ip.jpg 3840 2160', 'Scale eating scale eating scale.', 'One small figure stands on a path between endless dark rows. A huge shape hangs in the sky.' ),
		array( '/kGqmiSczyvmBeQdXzyy1SJeZMwW.jpg 2857 1607', 'The last line belongs to Chani, this is only the beginning, and it plays two ways at once:', 'The face of Chani in golden light.' ),
	),
	// Kinds of Kindness (2024)
	100120 => array(
		array( '/hCy8mx1KxNUjAWEzjvI8GrqWlZU.jpg 2855 1606', 'An employee whose devotion is his entire job description.', 'The face of Robert in dark, golden light.' ),
		array( '/k850EtcxWY1i4VImvizPJMavPPu.jpg 3840 2160', 'By the third panel you are not watching new stories anymore.', 'A small figure stands beside a pool in a green hall.' ),
		array( '/AfvjWX2KR9IZMpR3RYgg8DCpg80.jpg 3840 2160', 'Choose, or be used.', 'A woman in a brown suit walks a dog over a green field.' ),
	),
	// Everything Everywhere All at Once (2022)
	100121 => array(
		array( '/t6i7voak1JjCOeKtwn9mDUczkzY.jpg 1984 1116', 'Receipts everywhere.', 'The auditor drinks from a small cup. Her desk is full of paper.' ),
		array( '/nAUpDd7iGfESDomaeAWKeNABw4I.jpg 2432 1368', 'And then the rocks.', 'A rock with two googly eyes lies in the desert.' ),
	),
	// Poor Things (2023)
	100123 => array(
		array( '/ndvBWbUTbqixXNncSqGkEPUDZg0.jpg 1785 1005', 'A person, built in front of you, while the movie keeps a straight face.', 'Bella stands on the edge of a roof, high over a gray city.' ),
		array( '/yZlxnEukybWX6dVPihMbC0sMW8z.jpg 1920 1080', 'The production design hands each city its own palette and its own verbs:', 'An orange castle stands in the sea below a burning sky.' ),
		array( '/55a49ncnwmoUShqRLQcnytBRgth.jpg 1920 1080', 'And then Paris, and the brothel, which is where this story was always headed.', 'Women in long robes sit and stand around a fireplace. The floor below them is made of lit glass.' ),
	),
	// Nickel Boys (2024)
	100124 => array(
		array( '/eH3rQ2Uyk2Q8CGzh7W27xZs5oKp.jpg 2857 1607', 'Their friendship is the film’s spine.', 'A boy in a light brown shirt looks straight at us in a dining hall.' ),
		array( '/lRwOeCZJgLAp88oIYZE1Lol39uP.jpg 3840 2160', 'a fan, a belt of light, a held breath.', 'A hand reaches for a bare light bulb in the dark.' ),
		array( '/7bc8o5rSSOJ5Tfmd0Vq4y0Z9kX.jpg 2400 1350', 'The rationing is what makes the touch legible.', 'Two people hold each other’s hands on a table.' ),
	),
	// Eternals (2021)
	100125 => array(
		array( '/yRaeXVLLYmb2ersDDgkzvjxEmph.jpg 1424 801', 'Every few minutes, Eternals stops to watch the sun go down.', 'Two people talk above the sea at sunset.' ),
		array( '/tRpknleIHsE6sfT5pUskyRpV7u1.jpg 1480 832', 'conceptually enormous, visually staggering, emotionally unattended.', 'A red giant of stone and fire with six glowing eyes, dark against the stars.' ),
	),
	// Men (2022)
	100126 => array(
		array( '/7wYSKhpSOJVzXcJ1SsHzdihPeG1.jpg 2000 1125', 'Every one of them has the same face.', 'Two eyes look through a narrow opening in a dark door.' ),
		array( '/diuuCRPMaHGDNv2C5CbzIHwvl8B.jpg 1920 1080', 'Inside the house the light curdles from warm gold to a sickly chlorophyll', 'A woman screams in dark golden light.' ),
		array( '/kYQEzN5ABntXlEiSl4U2zMLLPlX.jpg 3840 2160', 'Harper has outlasted them.', 'Harper holds a knife at arm’s length in a kitchen. The wall behind her is red.' ),
	),
	// The Order (2024)
	100128 => array(
		array( '/si1DmBnPtL3fgPBfnPLRmtMw1wZ.jpg 2494 1403', 'Nicholas Hoult plays Bob Mathews with nothing you could call movie villainy.', 'Bob Mathews stands in a field beside a truck.' ),
		array( '/3ZSw7XsLbluyRgpH2sJQwwBXT8C.jpg 1920 1080', 'Then the action comes, and it lands as a rebuke to the genre it borrows from.', 'A man aims a rifle from behind a rock.' ),
		array( '/m91JVrUq4hylro30yES7vtvOwY5.jpg 1920 1080', 'Some history lessons have to be this cold to be believed.', 'A fire burns at a dark lake.' ),
	),
	// Judas and the Black Messiah (2021)
	100129 => array(
		array( '/sndCnDTB2LsjoWVp3Ig1syA8Wxj.jpg 1920 1080', 'On stage he is fire scaled up to weather.', 'Fred Hampton speaks on a stage under a banner with his name.' ),
		array( '/rap9CXmxZXnAg8NfqUIpPkakhcj.jpg 1920 1080', 'LaKeith Stanfield has the harder job, and he gives the film its rotting center.', 'O’Neal sits in a car in the rain and turns around.' ),
	),
	// Red Rooms (2023)
	100130 => array(
		array( '/azGXceROFtXCZQL9t9ZC6pmghds.jpg 1616 909', 'It is pointed the other way, at the gallery, at the faces of the people who came to watch.', 'The face of Kelly-Anne between other people in front of the court.' ),
		array( '/j4iiHIF9CEi9DouWMSBjBdFk0o1.jpg 3840 2160', 'glass condos, vacant squash courts, a courtroom lit like an operating theater.', 'A white courtroom, seen from the last row.' ),
		array( '/bLXG6LJB7UiVUZqCSYCcQzANvKm.jpg 1616 909', 'It is a layer of glass, and glass is thin.', 'An eye, close. A screen shines in it.' ),
	),
	// Nope (2022)
	100131 => array(
		array( '/b30859fwJOq8sBXmXf3lrePUEdO.jpg 1920 1080', 'It is a predator with the ecology of an audience.', 'A blue cloud hangs over dark hills at night. A line of flags hangs from it.' ),
		array( '/iUZ6ezLLv6LK82Tegq8B4J2YIwK.jpg 1551 872', 'Ricky is Nope’s richest idea and its most rationed character.', 'Ricky in a red suit and a white cowboy hat looks up at the sky.' ),
	),
	// Trap (2024)
	100132 => array(
		array( '/eRg1yeGQOnTWf2BwFnkDAfRmy9U.jpg 1920 1080', 'A father drapes a coat over his daughter’s shoulders.', 'Cooper and his daughter film a concert, in the light of a thousand phones.' ),
		array( '/tvGb3t6c5EaFMKuCwTnRcypZn0s.jpg 3840 2160', 'Niceness, deployed with precision, is a technology.', 'The smile of Cooper, close, half in shadow.' ),
		array( '/kJ8kLi9NxZxSYRyH6FTDwWLfrq0.jpg 3555 2000', 'a trap baited with tens of thousands of bystanders', 'The crowd in a hall of the arena, seen from above. The floor is red.' ),
		array( '/9nNfxWl05Y7uSDtOL8tNNysv2pr.jpg 3555 2000', 'Where it falls short of what it reached for is the third act, and the wobble is real.', 'Cooper sits alone at the table of a dark kitchen.' ),
	),
	// Shang-Chi and the Legend of the Ten Rings (2021)
	100134 => array(
		array( '/aUC2EqjYBzcJI7agWYHZs34CEaQ.jpg 2191 1229', 'a son squaring up to a father whose love and whose violence were always the same gesture', 'A man stands with his back to us. The room in front of him bursts into dust and splinters.' ),
		array( '/fJPi4W0jPoWpozDImYIy7w8HDNc.jpg 1920 1080', 'The finale descends into Ta Lo and dissolves into product:', 'Two fighters send bright beams of light at each other.' ),
	),
	// Sing Sing (2023)
	100135 => array(
		array( '/eh29O7Zond2BSgoXOI6hhr608JX.jpg 1760 990', 'The men set them in a circle, sit, and close their eyes.', 'The men stand close together in a circle on a dark stage.' ),
		array( '/p7n5jLHyhDU3lS3Kv79WFbf26TP.jpg 2000 1125', 'It is Tuesday’s rehearsal.', 'Men sit side by side in the rehearsal room and laugh.' ),
		array( '/6Kauflu2SwAuWp4LHE0NfHmKY9p.jpg 1802 1014', 'Theater does not cure prison, and the film never once claims it does.', 'Prisoners stand in a long line along a row of windows.' ),
	),
	// The Banshees of Inisherin (2022)
	100136 => array(
		array( '/cuUMz1yJuLSIoM6zIeA9jpY2ySV.jpg 1280 720', 'Padraic is kind, and kindness is his entire portfolio.', 'Padraic kneels beside his small donkey in the low sun.' ),
		array( '/eSaZq7INbWHqx3UsTU28Thgd0qU.jpg 1280 720', 'stillness, a granite sadness the film is careful never to fully explain.', 'The face of Colm in a round pane of glass, in the dark.' ),
		array( '/5SdVL4XJLpwK5bpiNDhVVzoq22B.jpg 1280 720', 'The ending restores the film to its terrible best.', 'A white cottage burns at the sea at night.' ),
	),
	// Spider-Man: No Way Home (2021)
	100137 => array(
		array( '/5BszbFQYcXRzZvPMTbpibOR5B3d.jpg 3840 2160', 'And the movie works anyway.', 'Spider-Man in a black suit holds a sign of orange fire. A man of white light stands behind him.' ),
		array( '/6HWCUCEgQFoQcZ5y2mWfsh9gDae.jpg 3840 2160', 'What comes through the crack is mostly atmosphere, and the film knows it.', 'The Green Goblin stands on his glider in gray smoke.' ),
		array( '/7a1hhDd31oQnVNGZgLSTE6zqUBF.jpg 2560 1440', 'That is not fan service.', 'Three men in the suit of Spider-Man crouch in the dark.' ),
	),
	// The Beast (2023)
	100139 => array(
		array( '/wU0IdkUii5LtJNR73UWdMtHc2gT.jpg 1824 1026', 'The catastrophe always arrives.', 'Gabrielle and Louis stand in a dark workshop. A fire burns behind them.' ),
		array( '/c9hpN1gc3RalhdHF0K5Umd7Bgxl.jpg 1824 1026', 'Each era gets its own cinema, and the 1910 stretch is the ravishing one.', 'Gabrielle drinks a glass of champagne in a golden hall full of guests.' ),
		array( '/6MxI0ik9tGbHrIT3odQqYbBuCaP.jpg 1842 1036', 'Watch her not react.', 'The face of Gabrielle in front of a bright green wall.' ),
	),
	// The Green Knight (2021)
	100141 => array(
		array( '/pPPXUJLKOnq6SqeLiZHIny7OG3h.jpg 1600 900', 'What he got was an appointment.', 'A dark figure with horns stands in a door full of light.' ),
		array( '/tj2y5w3LANYdBLZSP47J7ptyVO0.jpg 3840 2160', 'the natural world does not care about Gawain’s quest, or his code, or his name.', 'Paths cross in a wide brown valley below dark clouds.' ),
	),
	// The Holdovers (2023)
	100144 => array(
		array( '/AjXlbY42H4UqCMpCPL0JNdmbWjm.jpg 1920 1080', 'Barton Academy empties out for Christmas break, and what remains is what nobody came for.', 'Hunham shows a Christmas tree in the empty dining hall.' ),
		array( '/7T7EubgpgUeU5rxCw5b1G7lkNPm.jpg 2100 1181', 'a man who has fortified failure into philosophy.', 'Hunham sits at his desk between books and bottles.' ),
		array( '/1mGMDs3Cvunq83MJ7dQ67Fxz0hK.jpg 1280 720', 'Hunham takes the fall for Angus’s Boston detour.', 'Two people stand in front of a theater on a cold night.' ),
	),
	// Thor: Love and Thunder (2022)
	100145 => array(
		array( '/4bOdaXbUZM6DYYYRkqL7VaWosOP.jpg 1419 798', 'You can see the difference on Chris Hemsworth’s face.', 'Lightning flies around Thor. His eyes shine white.' ),
		array( '/lg4M14jJHL858bq9MUj4dmNAztY.jpg 3840 2160', 'Natalie Portman returns as Jane Foster carrying the perfect dramatic premise:', 'Jane Foster in the armor of Thor, with the hammer in her hand.' ),
		array( '/zIYDMqB9cEM0dEZB5VoJ7yB0urf.jpg 3840 2160', 'The Shadow Realm is striking.', 'Two small figures stand on top of a tiny gray planet. A white sun shines behind it.' ),
	),
	// The Power of the Dog (2021)
	100146 => array(
		array( '/IL2Ps9DEZ0poJIEjhs7mc5rQ40.jpg 1525 858', 'A life spent pretending, and the gut-punch of learning the pretending was inherited.', 'Phil kneels alone in the grass below dark trees and holds a cloth to his face.' ),
	),
	// The Marvels (2023)
	100147 => array(
		array( '/zINHLGXOonFPkxdD1C47EVNH2MU.jpg 2859 1608', 'A punch thrown in a New Jersey bedroom lands on a Kree warship.', 'Captain Marvel stands on a broken table in the living room of a family.' ),
		array( '/yqPJYoHVp7C8gkzVwT9umAhokwO.jpg 1288 725', 'The Kree call her the Annihilator.', 'Carol sits alone at a lit table in the dark room of her ship.' ),
		array( '/jm185ApHGWl8tUQU5VkuKwnDIyf.jpg 2859 1608', 'Iman Vellani is the best case the entire enterprise has.', 'Kamala stands in her costume in the living room and beams. Her family stands around her, and a man sits in chains in an armchair.' ),
	),
	// Triangle of Sadness (2022)
	100148 => array(
		array( '/gfw0FBRtydPEncZrrDF571gBoJv.jpg 2048 1152', 'The people who serve the drinks pay for the generosity of the people who drink them.', 'Yaya and Carl sit at lunch. A waiter works behind them.' ),
		array( '/93b9YDATlzzOjc6e2rgMm5TqBqM.jpg 1422 800', 'on Carl running through the jungle toward a decision already out of his hands', 'Carl runs past green and yellow bushes.' ),
	),
	// The Promised Land (2023)
	100150 => array(
		array( '/lg1eCq9YUIVNNqv2lErvcmaRORZ.jpg 1429 804', 'He is the power that inherits, sneering at the power that sweats.', 'Schinkel holds a rifle behind a large stuffed bear.' ),
		array( '/rr5bLvLmhI61vq4KiXiNd1URGeF.jpg 1429 804', 'A man who set out to found an estate accidentally founds a family', 'Kahlen lifts a board and looks down into a dark space.' ),
	),
	// The Worst Person in the World (2021)
	100151 => array(
		array( '/zzTuJFKS5jSoZ2PvzVwFnR0yHsn.jpg 3840 2160', 'a city on pause, and a bill quietly running underneath it.', 'Julie runs down an empty street and laughs.' ),
		array( '/221ZCcBHvyRNRmm8SM2cr9t4Vr2.jpg 2720 1530', 'Watch Reinsve’s face across a single scene:', 'Julie sits at a window with her chin in her hand.' ),
		array( '/1iYVKldcbrCDoxr05rWha1uv2UY.jpg 3840 2160', 'She is not the worst person in the world.', 'Julie smokes on a terrace high above the fjord of Oslo.' ),
	),
	// All of Us Strangers (2023)
	100152 => array(
		array( '/9o4uSsNoZAuyrxrUWoJBFqBho0A.jpg 1280 720', 'They are now younger than he is.', 'A father stands beside a large window. Adam sits in a chair and listens.' ),
		array( '/AicX4f0zdZlS0YUYWbXJtgeTTZ4.jpg 1428 803', 'The Christmas tree, the bulky telly, the Pet Shop Boys on the radio are not set dressing.', 'Adam stands in the room of his childhood, between old games and a radio.' ),
	),
	// Den of Thieves 2: Pantera (2025)
	100154 => array(
		array( '/lyMFxOlam1JWUDGPF7LFGsbkXao.jpg 3200 1800', 'He shoots the Riviera like a mirage.', 'A woman with long dark hair leans on a balcony above a pale yellow city.' ),
		array( '/aojV1ANwRNbL4DYfO4qELiXNZr6.jpg 3200 1800', 'two origin stories, one badge and one crowbar, traded by men too tired to posture.', 'A man in a black shirt sits at a café table below old trees. Two others listen to him.' ),
		array( '/8D1uHZLwq5MvyjG4YYpM2R22Ssi.jpg 3200 1800', 'This movie orders another round and proves it.', 'Four men from behind on a terrace, in the yellow light of the evening.' ),
	),
	// A Quiet Place: Day One (2024)
	100155 => array(
		array( '/z1aZkp16kzguKi3BHKCuRGRNGq4.jpg 3840 2160', 'On paper he is a gimmick.', 'A black and white cat looks through the bars of a fence.' ),
		array( '/xK2zuVv6sotTkNCy1CsOoyd5aKq.jpg 1280 720', 'this is the entry with the least fear in a series that was built on fear.', 'Two people stand in the dark and look at a burning bridge.' ),
	),
	// Titane (2021)
	100156 => array(
		array( '/fuY4AheaummEzaTnCCJ6YwSPHn6.jpg 1429 804', 'She dances at car shows.', 'The lights of a car shine in a dark hall.' ),
		array( '/y5XJANTOJ7GwGHU77deDzR4Dns3.jpg 2000 1125', 'I don’t care who you are, you are my son.', 'Vincent looks into the face of a young person, in deep purple light.' ),
		array( '/xzchYoiyZBpevhzRgwj3pHtU7uO.jpg 2000 1125', 'The metal was never the point.', 'A firefighter in black in front of a wall of yellow fire.' ),
	),
	// Ant-Man and the Wasp: Quantumania (2023)
	100157 => array(
		array( '/v4hrTmFk5DKXsCjKY79wtY7aLR0.jpg 2283 1284', 'Scott Lang is happy when this movie starts.', 'Scott Lang in his suit laughs with a man in a shirt and tie.' ),
		array( '/1DDEFrNYz6JSIyJB8voZnkHGnO5.jpg 3840 2160', 'The Quantum Realm hands him nothing to push against.', 'One tiny person walks with a light below huge dark green whirls.' ),
		array( '/xBWpJw4If1LGkGUdtqlZWdpVc71.jpg 3840 2160', 'Then there is Jonathan Majors, who walks off with the film in his coat pocket.', 'Kang screams. Blue beams of light leave both of his hands.' ),
	),
	// Argylle (2024)
	100159 => array(
		array( '/sCPc3SJmmBN6SaWY1XjQzB4aA3v.jpg 2852 1604', 'Locations look like the envy shots in a travel agency window.', 'A woman in a gold dress sits on a red motorbike and aims a gun. White walls and blue hills are behind her.' ),
	),
	// West Side Story (2021)
	100160 => array(
		array( '/qYLoVe0UKahrFdFlLQaO7Ql2Mmr.jpg 3050 1716', 'The peak is America.', 'Anita turns on the street in a yellow dress. The houses behind her are a blur.' ),
		array( '/u4hcRd8wSaLsDTNPIHrPIQL7JHl.jpg 3050 1716', 'Only the light.', 'Long shadows of two gangs stretch across a dark blue floor.' ),
		array( '/uGfnXYsDvjh9tsfURi4rDM2g4Pe.jpg 3050 1716', 'The soft spot sits at the exact center of all this.', 'Maria and Tony stand in the dark, close enough to kiss.' ),
	),
	// Barbie (2023)
	100162 => array(
		array( '/fRyYKQdsXIjw26MendWxpWmvnBs.jpg 3680 2070', 'The record scratch is the best joke in the film.', 'Barbie dances in a silver dress under the disco lights.' ),
		array( '/thIw3rRpFi4p8UPOmmp0ZKGO7wF.jpg 1336 752', 'Barbieland is built for real', 'A pink car and a yellow van drive through a pink town. A big sign on the mountains says Barbieland.' ),
	),
	// Deadpool & Wolverine (2024)
	100164 => array(
		array( '/eJtgWfY9Dzayf4fAspjC8Oqz4S6.jpg 2853 1603', 'Deadpool pre-chews every emotion before you are allowed to swallow it.', 'Deadpool sits on the back seat of a car full of blood and waves.' ),
		array( '/9S08XDK1Ewh5xjENFor46PYz9ZS.jpg 2254 1268', 'On paper that is a cameo buffet.', 'Dozens of Deadpools in red suits fill a street. One of them has long blond hair.' ),
		array( '/vuMzJuQPz9AgdzizDIweQA0422n.jpg 3840 2160', 'I felt something exactly once.', 'Wolverine in the yellow suit looks down, in green light.' ),
	),
	// All Quiet on the Western Front (2022)
	100165 => array(
		array( '/wtOoAbevdbr5kcqhKNoDlRfyiHN.jpg 2175 1223', 'Paul packs mud into his ears and hears it anyway.', 'Paul stands in front of a bunker. Mud covers his face and his hair.' ),
		array( '/mI3OtZVO132pYSe7Bvli98pJ6cc.jpg 1920 1080', 'A machine that needs no villain is scarier than one wearing a mustache.', 'A long line of soldiers walks along the horizon in deep blue light.' ),
	),
	// Beau Is Afraid (2023)
	100166 => array(
		array( '/s7r0rhjaj81RdEihbUdfTpIgxHV.jpg 1920 1080', 'Kindness, in this house, is a form of custody.', 'A woman leans down with wet eyes and talks to somebody.' ),
		array( '/e1uCMe2lqxqVq08GXCVCYYoIzEf.jpg 1920 1080', 'It is exhausting, hilarious, horrifying, and profoundly sad, often inside the same minute.', 'A stage with yellow paper trees. An angel floats above a man.' ),
	),
	// Babylon (2022)
	100168 => array(
		array( '/n0DEo8fxMlCh2Kt9vDxD9ZyP4Gm.jpg 3822 2150', 'Singin’ in the Rain turned the transition into a joke with a happy ending.', 'A choir in pink raincoats sings and waves.' ),
		array( '/kRnhnAoCxtqVyrVtN2OGJrgX0S.jpg 2859 1608', 'The thing they made is still the most beautiful public dream the century produced.', 'Nellie LaRoy in a red dress on a painted floor, seen from above. She laughs with closed eyes.' ),
	),
	// Flow (2024)
	100169 => array(
		array( '/4UYCamOf8q6UWPPl2tsiZSlmDW7.jpg 3840 2160', 'the cat climbs aboard a drifting sailboat already claimed by a capybara', 'The black cat sits on the boat in warm light. Old walls stand in the green water.' ),
		array( '/vkq14A1J0tT1VjM4cEW7oG8kDxe.jpg 3840 2160', 'The boat is the movie’s whole moral world, and its rules are the rules of any lifeboat.', 'A boat with a red sail glides through a drowned city full of green trees.' ),
		array( '/or6VWsJMtNyr5cuBhNa9MJnIrYu.jpg 3840 2160', 'Not the promise that the flood will spare you.', 'A capybara, a lemur, a dog and the cat stand side by side.' ),
	),
	// Do Not Expect Too Much From the End of the World (2023)
	100171 => array(
		array( '/uVZTxJUYc4hEuO7fVWebQQZ6xpd.jpg 1920 1080', 'What happens in between is driving.', 'Angela at the wheel of her car, in black and white.' ),
		array( '/lt3AjfgkwGQOYhZ5TLIacEuWHXQ.jpg 1920 1080', 'Underneath the filter, Manolache is doing the real work, and it is worth watching closely:', 'Angela blows a bubble with her gum. Her phone stands beside her.' ),
		array( '/x99OgAih8IqExZ2gEoSdBG6jeKy.jpg 2250 1266', 'The world is not going to apologize.', 'Angela closes her eyes and rests her head on her hand.' ),
	),
	// Black Panther: Wakanda Forever (2022)
	100173 => array(
		array( '/m4Q5Izn5XGzId6iiAIoj2sgZVS3.jpg 3840 2160', 'The last wall holding Shuri upright goes down with her.', 'A throne room with columns of fire. Water stands on the floor.' ),
		array( '/sC6hk9GQe4CUxRYpeWPTdvt2zAb.jpg 3840 2160', 'And then there is Namor, the best new thing Marvel built in all of Phase Four.', 'Namor wears a golden helmet with large feathers.' ),
	),
	// Furiosa (2024)
	100175 => array(
		array( '/4F0usJjZUOk7KutimMmUpSo6TAd.jpg 1281 720', 'Out here you are always one drop from stopping.', 'A tower of dark rock stands alone in the desert.' ),
		array( '/g2QDxkiMFtYcpnXbmLp3ywhNUBZ.jpg 3840 2160', 'Chaos burns fuel for applause.', 'Dementus spreads his arms in a cloud of red smoke.' ),
		array( '/84j84SdeQRJqeNnqkKKExeiUAgW.jpg 3840 2160', 'they are mobile torture devices that scream as they drive.', 'A gunner on a war machine aims a harpoon in the dust.' ),
		array( '/1PpQ7I61mlt1a1uOLCDWavV9p63.jpg 1420 799', 'Revenge heals nobody out here.', 'A small dark figure on an empty orange plain.' ),
	),
	// Evil Does Not Exist (2023)
	100176 => array(
		array( '/atg1iMvbImIWt9KfFyyF8hHU4Sw.jpg 3840 2160', 'He ladles spring water into jugs for the udon shop.', 'A man kneels at a stream between trees and fills his jugs.' ),
		array( '/qAQjdx0fIOScTQ7ehn3S2clmVRi.jpg 2022 1137', 'What makes Hamaguchi dangerous is that he will not hand you wolves.', 'A man crouches at a blue lake. The trees stand on their heads in the water.' ),
		array( '/zfcvEt3lJSjYw7VadKrG9mw01A7.jpg 3840 2160', 'Hana is late coming home.', 'A girl in a blue coat stands on a tree stump in a snowy forest.' ),
	),
	// Decision to Leave (2022)
	100177 => array(
		array( '/xc2O1CeZyGzrUYAS97ujSCRTP3x.jpg 2130 1198', 'He watches her for hours, and you realize that is attention.', 'A man stands on a roof at night. An orange window grid in front of him is out of focus.' ),
		array( '/emHsOVUm1XsT4tDD2V0qGkYOI0i.jpg 2137 1202', 'a confession of ruin was the only love language a man like him possessed', 'Hae-jun and Seo-rae walk down the steps of a temple garden below one umbrella.' ),
		array( '/3bledIR5SRyXrLunEK8sg6ZH5eA.jpg 1428 801', 'Then the beach, and every debt is settled.', 'The sun sinks into a rough blue sea under an orange sky.' ),
	),
	// Inside Out 2 (2024)
	100178 => array(
		array( '/lDrKLfOzfaPstvL7JfHc5dpaKgE.jpg 1902 1070', 'Anxiety runs her on forecasting.', 'Anxiety pulls the levers of the console. The other emotions look on.' ),
		array( '/3SPppxKWBOocX9riE7nmteMh1lI.jpg 1429 804', 'A workplace where the worrier no longer works alone.', 'Envy and Anxiety sit side by side at the console.' ),
	),
	// Guardians of the Galaxy Vol. 3 (2023)
	100179 => array(
		array( '/1wMj4nKXjDKd8h8V4QwVmeD0RdF.jpg 3840 2160', 'You invested. Now you pay.', 'Rocket as a young raccoon looks out of the dark.' ),
		array( '/cfeFqkQesnqUB7cxVhPnJjUt0EY.jpg 1920 1080', 'The gap is love.', 'The Guardians walk side by side. Fires burn behind them.' ),
	),
	// The Odyssey (2026)
	100455 => array(
		array( '/452klCrCItZhlpCXU3NEclvnX3n.jpg 3840 2160', 'played by Matt Damon as a hero so overhandled by culture', 'Odysseus with a long gray beard sits below a roof of reeds.' ),
		array( '/jxNQS1uw9Wd7k237zv5AerO0iz8.jpg 3840 2160', 'Storms, gods, monsters, sex, pride, guilt, or the oldest excuse in the book:', 'A ship with a red sail on a dark blue sea.' ),
		array( '/uSQiyCUEiquQDKuGSq5juFcNIzZ.jpg 1336 752', 'They survive because cultures keep stealing them back from museums.', 'A soldier in a helmet stands beside the statue of a woman. Sparks fly through the night.' ),
		array( '/j5x3ldFBiLRB41Rxfzb9vSxeX16.jpg 2837 1596', 'Penelope’s rage is not ornamental suffering.', 'Penelope stands in a hall in a dark green dress. A person in red stands behind her.' ),
		array( '/ketTouMnGUrhTAPKWluBFBV6EIR.jpg 3840 2160', 'Troy’s fall is ugly enough to poison the victory without tipping into misery tourism.', 'Soldiers fight in front of a burning wall. Their shadows are black.' ),
	),
	// A.I. Artificial Intelligence (2001)
	100692 => array(
		array( '/3gLEknfJfpYLUT9BaeWBpArK6dD.jpg 3840 2160', 'He holds his eyes a beat too long where a child’s eyes would have moved.', 'David sits in blue light. His teddy bear sits beside him.' ),
		array( '/oQvdAZ6MqgqQq0giJOtabT4QmvT.jpg 2048 1152', 'The rest of the movie is the wound healing in the wrong direction.', 'A dark figure with bright wings leans down to a small boy.' ),
		array( '/dCjJLe2OaC4iNdG8AFnDmLW8VAg.jpg 1920 1080', 'From there the film widens into an atlas of cruelty.', 'Pink and purple neon signs shine over a city at night.' ),
		array( '/cpZ8n5xrH4Rye1jnOmohwSlZtTJ.jpg 1280 720', 'Watch a child finally receive what he was built to seek.', 'A slim silver figure lays its hand on the head of David.' ),
	),
	// The End of Oak Street (2026)
	102626 => array(
		array( '/4h2Zed8qtHRi6AMTWZjEM6MNCOK.jpg 1896 1066', 'Some people miss the movie monsters.', 'Two people stand in a garden in the haze. A large dinosaur walks between the trees.' ),
		array( '/obAq8jIYhGCzAvTXLlULKDgQz34.jpg 3840 2160', 'My favorite scene in the film has no dinosaur in it at all.', 'Greg and Denise hold each other in a dark car.' ),
		array( '/iyzcFGWYb02CR0ofIQWGUFWNhx9.jpg 2234 1255', 'The phone calls Denise made in the opening, the ones you barely registered, come due.', 'Denise leans over a stack of books and talks to the librarian.' ),
	),
	// Teenage Sex and Death at Camp Miasma (2026)
	102627 => array(
		array( '/4UsIttyw3vNC5NfVJ0UyDkNU01U.jpg 1920 1080', 'Meta-slasher, movie about movies, quotation marks around every kill.', 'Two people stand in the dark in front of a screen. A huge blue eye fills it.' ),
		array( '/8I1HB7zyGJ4FB6Q2jkbrJExF5EI.jpg 3840 2160', 'it works as a slasher.', 'A figure in white with a square frame for a head holds a spear at night.' ),
	),
	// Tony (2026)
	102628 => array(
		array( '/kg7DV23DIDsYFf7ly5ueE5FRKOA.jpg 3840 2160', 'pick a summer instead of a life.', 'Two people lean over the side of a boat at dusk. One of them holds up a lamp.' ),
		array( '/m5AX5CSpRT5Cvuo8pLungzWI4Zu.jpg 1300 731', 'And everybody in this thing is cooking.', 'Two cooks work in a bright kitchen. Outside, two young men carry boxes along the house.' ),
	),
	// The Invite (2026)
	102629 => array(
		array( '/sRjH8NdpEHHxVZpqGpzFRBrEVPA.jpg 1846 1038', 'It is a doubles match, and everybody holds serve.', 'The four of them sit around a low table in a dark living room.' ),
		array( '/7f7s2iiLiEKmgKR4IY6dMgWIXm9.jpg 3840 2160', 'Invite accepted.', 'Three people stand at the door of a dark living room. A man looks at them.' ),
	),
	// Spider-Man: Brand New Day (2026)
	102630 => array(
		array( '/x7lgzV34fnS2y11DCwT84e4GcjT.jpg 1522 856', 'Nobody knows Peter Parker.', 'Spider-Man hangs in the air, high over the streets of New York.' ),
		array( '/6jo63G8kIMNNWzunMTjg0TS92mD.jpg 1795 1010', 'Bruce Banner talks about his other self the way a man talks about a disease', 'The angry face of the Hulk fills the picture.' ),
		array( '/tdqfRXQlAXZXiWLo2bQXfirkRrz.jpg 3562 2003', 'Peter’s loneliness was the pitch;', 'Peter sits alone in an empty subway car.' ),
		array( '/di52ST2PwEi7tHpwGJvDojYho6c.jpg 3588 2020', 'It is that apartment, the moving eyes on the mask, a kid explaining himself to nobody.', 'The mask of Spider-Man in golden light. The left eye is narrow.' ),
	),
	// One Night Only (2026)
	102631 => array(
		array( '/8s4i2eyslGj1bJeu0APOADt4j5I.jpg 2240 1260', 'Then the movie remembers its premise.', 'A man sits in the subway. A couple kisses beside him.' ),
		array( '/nxvMQYCmPxXJhT0Gp54eZk4FCCl.jpg 2846 1601', 'all invitation, no appetite.', 'A man and a woman look at each other across a table. A couple kisses behind them.' ),
	),
	// The Dog Stars (2026)
	102632 => array(
		array( '/s4PIqDlMj3DC5PJl9rtnpi62ziw.jpg 2178 1224', 'What surrounds Elordi is a machine running at idle.', 'The propeller of a yellow and red plane turns.' ),
		array( '/y0bRKf4DOpzbEKCAQIr0O9f7trb.jpg 2181 1227', 'The dog is the tell.', 'The pilot and his dog sit side by side in the plane.' ),
	),
	// Resident Evil (2026)
	103064 => array(
		array( '/pJQAG4cLAyFh5rfeV26bjlCGNnl.jpg 2488 1399', 'The film opens on a phone call, and the call is the movie in miniature.', 'Bryan in a knitted cap, with the receiver of an old telephone at his ear.' ),
		array( '/3anGCq1JuYN6qSpgAi8iBlc5ANJ.jpg 1422 800', 'When Bryan finally has company, the comedy gets drier.', 'A man in a white coat full of blood stands in front of a steel door.' ),
		array( '/60wwvSHwFH1W49gRyFqEqqFj7cs.jpg 1422 800', 'The scares are startle, not dread.', 'A car drives through a dark forest. Its lights color the road red.' ),
	),
	// Hope (2026)
	103490 => array(
		array( '/AqfRX8IEqDytMoB8cf9ndGaHwgB.jpg 1920 1080', 'Na shoots the early destruction in daylight, which is the bravest choice here.', 'A tall monster chases a policeman through a street, under a bright blue sky.' ),
		array( '/bcoNyrCrVKN5oGftvyPQ6NzvqeY.jpg 3840 2160', 'It is still a wild ride.', 'A rider fires a gun in a dark green forest.' ),
	),
	// The Uprising (2026)
	103491 => array(
		array( '/yQYeYysNkoYdYWVuqLmjRB59pIS.jpg 3840 2160', 'Ploughman caves in a soldier’s skull with a rusted hand tool.', 'Two rebels scream in a narrow street in front of a castle.' ),
		array( '/aApJey0rJ6dZcvENxX3MMnsK6mt.jpg 3680 2070', 'the fragile balance between ideological purity and political compromise.', 'Two women of the court in fur, pearls and high headdresses.' ),
		array( '/g9vFkwwmMGhrjiIhvhNCgjxfd5v.jpg 3678 2069', 'The 1381 revolt ended in gut-wrenching, unmitigated tragedy', 'A young woman with short hair looks at someone in blue night light.' ),
	),
	// Primetime (2026)
	103571 => array(
		array( '/9m0tVJ6JRIbqwtbJThDPFtAn6CY.jpg 1921 1080', 'When he finally walks into the kitchen and says “Why don’t you take a seat?”', 'Chris Hansen comes through a door in a tan jacket, with papers in his hand.' ),
		array( '/tM8E7ukTRuQUGrQUbJmyJUBrSpn.jpg 3840 2160', 'A thunderstorm comes down over the sprawl and the film turns Southern gothic.', 'A man in a vest stands in the rain in blue light, seen from behind.' ),
		array( '/pjwkNYUmDTUTTAnwS2CSdnsrnJO.jpg 2560 1440', 'It was everyone watching from home.', 'A wall of 4 screens shows one large face.' ),
	),
	// The Social Reckoning (2026)
	103731 => array(
		array( '/eK5zdbUlMNNswUlegkazcO8PAAZ.jpg 2906 1635', 'a dutiful, respectable, and ultimately dry docudrama about institutional cowardice.', 'A conference room behind glass, with 5 people around a white table.' ),
		array( '/wHJkY5VaQhqZLqA8QJmBVD3SlLP.jpg 3271 1840', 'Then there is the spectacle of Jeremy Strong stepping into the sandals of Mark Zuckerberg.', 'Zuckerberg in profile at a hearing. His face is large on the screen behind him.' ),
	),
	// Clayface (2026)
	103867 => array(
		array( '/m5QjOdBBIKZoMCJ1bfm97A1BhLH.jpg 2477 1393', 'a gruesome blob that used to be a handsome actor', 'Hagen behind a wet window. Red and green lights shine around him.' ),
		array( '/pwWR1DRjoFxwdH0jI2elBdXTF1F.jpg 2475 1392', 'We almost never sit with Matt Hagen as an ugly thing.', 'A face in bandages on a hospital pillow. Only the eyes and the mouth are free.' ),
		array( '/f1TVhqJJdxMvUsUDuKHS0ekgYkk.jpg 3840 2160', 'The effects themselves are cool.', 'A hand lies on a face that has no eyes and no mouth.' ),
		array( '/zfGsAKgnxxbgwBYlo2R9TSZcXPB.jpg 2473 1391', 'Where did the grief go?', 'A hand of clay falls apart in front of a blue-green ground.' ),
	),
	// Godzilla Minus Zero (2026)
	103966 => array(
		array( '/cYxQ5Q9IyHf6gZoXCrzOFOErMNw.jpg 1408 792', 'Godzilla, regrown and bigger than before, surfaces offshore at the worst possible moment.', 'Godzilla stands face to face with the Statue of Liberty.' ),
		array( '/3F93Y4R7vyaQdxSlyb6u06GMg5n.jpg 2560 1440', 'The sequel puts a plane in front of him and waits to see what he does with it.', 'A pilot in the open cockpit of a fighter plane, seen from above.' ),
		array( '/wBW8FIG3NSZn4ChRfa8NKX9WU73.jpg 3840 2160', 'Ghidorah’s long necks let a head drop all the way to the street', 'Ghidorah spreads its wings under a gray sky. Its 3 heads look in different directions.' ),
		array( '/3oFAurO6i0EhMM8IvivPwRqj5dA.jpg 1280 720', 'It has people under it, and you know their names.', 'A woman with a white patch on one eye looks out of a window.' ),
	),
	// Godzilla Minus One (2023)
	103970 => array(
		array( '/7N4X1VG13mmhyLASdJFgDmzjZ2s.jpg 2400 1350', 'The numbers behind the illusion are almost absurd.', 'The wreck of a large ship lies in a green sea, with a small boat beside it.' ),
		array( '/io7TGXUTvyngaONUxq23N91L3VM.jpg 1500 844', 'Here, Yamazaki turns Godzilla’s atomic breath into a sequence of pure, suffocating dread.', 'Godzilla breathes a beam of white and blue light.' ),
		array( '/lNYL5SmwPF6ZduXeOWiU9gFBSuG.jpg 1423 800', 'Shikishima, still hunting for a clean death, has other ideas.', 'Shikishima in the cockpit, with pilot goggles on his forehead.' ),
	),
	// The Further Mis-Adventures of Cliff Booth (2026)
	104099 => array(
		array( '/qqPspJFy0XrEoVTKZdp0Em7kej6.jpg 3029 1704', 'He negotiates, he calculates, and when the math breaks, he shoots.', 'Cliff Booth sits in a green room in a brown jacket and listens.' ),
		array( '/mqgnKCvDK7cXpfj8soHbiay4LAu.jpg 2998 1687', 'Tarantino winks. Fincher does not.', 'A man in sunglasses sits in a car in a film studio. Lamps, cameras and a blue wall stand around it.' ),
		array( '/xo7UIi5NaxPWtKvaL6nkkCkZ5Iy.jpg 1920 1080', 'This one has a Red Apple commercial too, and it is Margot Robbie as Sharon Tate.', 'A television shows a woman in a cowboy hat with a cigarette. The words read: Sharon Tate for Red Apple.' ),
		array( '/aRO4TuqF8dkRCb5tPlsSlpJbmQD.jpg 3840 2160', 'And the movie knows something about a man like Cliff.', 'Cliff at the wheel of his car at night, in a yellow shirt.' ),
	),
	// The Bridges of Madison County (1995)
	104236 => array(
		array( '/icKtei2gU2D6dHueIwvVEyfT8OF.jpg 3840 2160', 'the stranger who drifts into town, belongs to nobody, and leaves.', 'Robert sits at the wheel of his truck. A woman rests her head on his shoulder.' ),
		array( '/b6JLeVKNeDEbJBaJik22yio4q8n.jpg 2516 1415', 'She carries those four days for the rest of her life.', 'Francesca lays her head on the shoulder of Robert. Her eyes are almost closed.' ),
		array( '/4xoQmWLQrwQ820HoFbanc5z8o1l.jpg 1920 1080', 'Robert has already stood in the street in the rain', 'Robert stands in the rain. His wet hair lies on his forehead.' ),
	),
	// A Perfect World (1993)
	104237 => array(
		array( '/2W5JoAxKwt9JqAXGQkZg5NuzLIh.jpg 1422 800', 'What is left is a man and a child in a stolen car, heading for a postcard of Alaska that the man carries like a deed.', 'Butch shows the boy a revolver in the front of the car.' ),
		array( '/A48rpwzgjCu1OEtx1KkVs0nDjFN.jpg 1422 800', 'The rule is that nobody hits a child in front of Butch Haynes.', 'Butch sits at the wheel in sunglasses and looks at the boy beside him.' ),
		array( '/yQiw9SuyVm6WjV2GiX4Yrczu1tm.jpg 1600 900', 'Butch, gut-shot, follows the boy across a meadow and sits down against the tree he has climbed.', 'Butch and the boy sit under a tree and look over a meadow, seen from behind.' ),
	),
	// The Good, the Bad and the Ugly (1966)
	104241 => array(
		array( '/dLyBXzo28skBTp4y0qhTgtXV5TR.jpg 3840 2160', 'a hand, a holster, a pair of eyes, then closer on the eyes.', 'Two eyes under a wrinkled forehead fill the whole picture.' ),
		array( '/mCACsUo3EvsxqL7UleTd9S439PK.jpg 3840 2160', 'Angel Eyes, played by Lee Van Cleef, is hired to kill a man', 'A woman and a boy at a table look to the door. Angel Eyes stands there against the light.' ),
		array( '/wz3VaM0RCNTFf3Z6KYOgr2LFaBY.jpg 1451 816', 'the brother who became a priest and wants nothing to do with him', 'Tuco drinks from a bottle below a painted crucifix.' ),
		array( '/zEweaWb2LrGmktKAGue7UFkx0O4.jpg 2880 1620', 'The filmmaking is all scale.', 'Three men stand far apart in a round clearing of stone. Hundreds of graves lie around it.' ),
		array( '/3XEo7MxJLQhZ7RKZlFRPXu2I6Ft.jpg 3840 2160', 'It is mercy performed as a trick shot, from a distance, by a man who is already leaving.', 'Tuco on a grave marker, seen through a noose.' ),
	),
	// Dirty Harry (1971)
	104245 => array(
		array( '/pk3ibBCVi2lfjk3P2aEs2J31oIK.jpg 2048 1150', 'the squint, the economy, the sense that speech is a tax.', 'The face of Harry Callahan in deep red light.' ),
		array( '/5lPSNJ1ZPdr2rJjnNwGbmt7tphF.jpg 2805 1578', 'Bruce Surtees shoots a real city and lets it go dark.', 'A man from behind at night, in front of the Golden Gate Bridge.' ),
		array( '/9TydqayShf23jROJACvLVSpPuQs.jpg 2805 1578', 'Not the gun, though the gun is a great prop', 'The barrel of a revolver, close, in front of a blue sky.' ),
	),
	// Mystic River (2003)
	104265 => array(
		array( '/1NrZdvzoTMD6k2xQ7U0yts7Xtex.jpg 3840 2160', 'A father shoves through a police line at the edge of a city park.', 'Sean looks down between the leaves of the park. A man stands behind him.' ),
		array( '/k3bImZSRrBUgA5Sln4TGJliwJPh.jpg 3840 2160', 'He is gone four days before he gets away.', 'A boy looks out of the back window of a car.' ),
		array( '/mls9x1B7VTLvg1EB0hP5NLU3Npj.jpg 3840 2160', 'plays fear as something that reaches the eyes first', 'A woman holds a man in a dark kitchen. He hides his face.' ),
		array( '/yT3wOZZCcHkBbeyOL4cnGNgr3zW.jpg 3840 2160', 'faces come up out of the dark and sink back into it', 'The face of a man comes half out of the dark.' ),
		array( '/fri3fc2xzrA935ErKBsyv8trnG7.jpg 1280 720', 'Jimmy is not punished.', 'Jimmy sits alone on a porch in the last light.' ),
	),
	// Million Dollar Baby (2004)
	104266 => array(
		array( '/5go3KeFlABoUUPbpwejG4PRfjBt.jpg 1920 800', '“I don’t train girls,” he says.', 'Maggie and Frankie shake hands beside a punching bag. Only their outlines show in front of a white wall.' ),
		array( '/mqthjNTF0AYf2cMVX6nwVPqL8Ce.jpg 2191 1232', 'The film that takes over is a room.', 'Frankie sits in a waiting room with a book, beside Scrap.' ),
	),
	// Gran Torino (2008)
	104273 => array(
		array( '/8G3vBykJSCnC4i1pX5LD0GkxiSm.jpg 1280 720', 'The neighbors answer by covering his porch with food and gifts, to his disgust.', 'Walt sits at the table of his neighbors. They fill his plate.' ),
		array( '/9DYSa4aKDHzfwlCMluBstpmR6vO.jpg 1280 720', 'beer, dog, porch.', 'A porch in the evening. The dog lies on the steps, and the car stands on the street.' ),
		array( '/vTc0Jf4d32heLQJCVj4P5ewt3yv.jpg 1280 720', 'What do you do with a lifetime of being good at one terrible thing?', 'The old hand of Walt rests on the arm of a chair in the dark.' ),
	),


	// Journal: Clint Eastwood Spent Fifty Years Prosecuting Clint Eastwood
	104216 => array(
		array( '/vbZbbmksnvZVqGg55DFjr1DozjW.jpg 2265 1274', 'a poncho, a cigar, and a draw faster than thought', 'A gunman in a green poncho stands alone in a wide, empty street, with a cigar in his mouth.' ),
		array( '/mP9SyBQTNCU9lFsQiBjP6eqceO7.jpg 1436 808', 'the only question the movie asks is what he will do', 'A young man in the jury box listens to a lawyer in a dark courtroom.' ),
	),
	// Journal: Clint Eastwood Never Said Action
	104217 => array(
		array( '/ziaGV1MpymP2A8ZUhGs3V14DY4t.jpg 1920 1080', 'one battle filmed twice, once from each side', 'A soldier with a rifle sits on a hill and looks down at the smoke on the beach and at the ships.' ),
	),
	// Journal: The Last Thing Clint Eastwood Showed Us Was a Door
	104218 => array(
		array( '/sS64skl7b0vkl6cDZcVgulIczLd.jpg 2142 1205', 'There is Nicholas Hoult’s face, which Eastwood shoots the way other directors shoot car chases', 'Justin Kemp looks straight ahead. Another juror sits behind him, out of focus.' ),
	),
	// Journal: Clint Eastwood Went to Italy and Took Notes
	104219 => array(
		array( '/x7wqfKozbu7kjpDIZokZ1l1ysyg.jpg 1548 870', 'Rick takes the offer as a confession of defeat.', 'Rick Dalton stands with his stunt double under the green sign of the Musso & Frank Grill.' ),
		array( '/jG4rkz9VGVsRD9WQRM6Jhak3ftz.jpg 2550 1435', 'There is never going to be another one.', 'Two riders talk in the blue light of the night, in Unforgiven.' ),
	),
	// Journal: Robert Eggers Made a Werewolf Movie in Middle English and I Have Never Been More In
	34650 => array(
		array( '/nKtwArjSVoS5EmOfVhlMid9SWRv.jpg 2048 1152', 'that thing only an Eggers film has', 'A family says its prayer by candlelight, at the table of a dark farmhouse.' ),
		array( '/1mmzIy0VzBgxdYejTlpBEaIJeyp.jpg 2451 1379', 'Lily-Rose Depp is back after walking through the fire of Nosferatu', 'The face of a frightened woman in the blue light of the moon.' ),
	),
	// Journal: It Took Tom Cruise 40 Years to Become Digger Rockwell
	99647 => array(
		array( '/z0T8A3fkAQlx4mWZ1eTiFSZwOMX.jpg 1920 1080', 'strip an actor down to something they did not know was in there', 'One small figure walks across a frozen lake between mountains with snow.' ),
		array( '/jrDMVTFr58kornvyzkoQ9akXTVv.jpg 3840 2160', 'the one thing his entire persona is built to never do', 'A man with a cowboy hat leans back in a wooden office, under a large oval light.' ),
	),
	// Journal: The new trailer for Christopher Nolan’s The Odyssey will premiere Monday on The Late Show with Stephen Colbert
	30159 => array(
		array( '/3SIisGXmRW0yRy7V2IIjSBonTyf.jpg 3771 2121', 'the wooden horse dragged through the gates of Troy', 'The wooden horse lies on its side in front of the gates of a city in the desert. Many men pull it.' ),
		array( '/sHoTC2lSkoIah6TcjUHaTFUTgXD.jpg 1920 1080', 'They are in the ropes tying Odysseus to the mast.', 'Ships with dark, square sails cross the sea in the evening.' ),
	),
	// Journal: Paramount Let Street Fighter Be Unhinged. Thank God.
	32937 => array(
		array( '/3dO6wNe1jeIwRVOf8WN9Cf90cx8.jpg 3840 2160', 'the one being stalked by the thing in the house', 'Chloe sits in a dark bedroom in red light. Her family looks in from the door.' ),
	),
	// Journal: Marvel Cast the X-Men Like a Filmmaker’s Movie. Adam Driver as Sinister Is the Tell.
	101570 => array(
		array( '/2uxwilNNOT83YCnvHfsDZkn8uOu.jpg 1523 857', 'damage, depression, the actual insides of its characters', 'A man lifts one arm in front of a row of headlights in the night, in Thunderbolts*.' ),
		array( '/hg0aMSED4lX7l2Rma2EtwphaVX8.jpg 2844 1600', 'Either he plays it dead straight and becomes genuinely frightening', 'Kylo Ren stands in a blue forest with snow, beside the glow of his red lightsaber.' ),
	),
	// Journal: A Quiet Place Part III Is Shooting in New York, Which Means Krasinski Is Chasing Scale Again
	31451 => array(
		array( '/6NL1YrLlrlEnRRmZ43OT5YLR8zp.jpg 3840 2160', 'The aliens were fast, the humans were quiet', 'A red light bulb burns in the dark.' ),
	),
	// Journal: The New Doomsday Trailer Still Won’t Show the Face. That’s the Whole Play.
	101571 => array(
		array( '/fc5YvTpyB2YnaLVhmQkef79RUzE.jpg 1422 800', 'Tony Stark died five minutes after finally getting a family', 'The first arc reactor in a case of glass, with the words: Proof that Tony Stark has a heart.' ),
		array( '/Ad0C6CKwmp9mNz2iit2r9shuZTN.jpg 2179 1226', 'The moment the mask comes off is a moment about Tony Stark', 'Doctor Doom opens his arms in front of a low sun. He wears his mask of metal.' ),
	),
	// Journal: Justin Kuritzkes Writing Spider-Man Is the Most Interesting Blockbuster Hire in Years
	32663 => array(
		array( '/gkQkySPAvLukDDTdWD2qgalcppa.jpg 1849 1040', 'In Challengers, nobody is only saying what they mean.', 'Patrick and Art stand at a table with flowers, at a party in the evening. Both look at the same person.' ),
		array( '/a8ySiPpSF77GnatjB8oWPDrmiZI.jpg 3840 2160', 'He needs a script that treats Peter Parker as a person', 'One wide eye behind the torn mask of Spider-Man.' ),
	),
	// Journal: Nathan Fielder, Lance Oppenheim, and the Staring Contest of the Century
	102620 => array(
		array( '/bfywiyP0aZZVbUiTt3X1rjbdU7B.jpg 2560 1440', 'set Venice buzzing with a nine-minute ovation', 'A man shouts with wide eyes, in pink and green light, in Primetime.' ),
	),
	// Journal: Lindelof’s Dead Star Wars Movie Sounds Like the One They Should Have Made
	32185 => array(
		array( '/cSmLFs4wYyugG9BmPMNjd0MqQx8.jpg 2901 1632', 'the audience wants to feel the way they felt when they were twelve', 'Luke Skywalker looks at the 2 suns of Tatooine as they go down.' ),
	),
	// Journal: Sebastian Stan Is Having the Best Week in Cannes
	32313 => array(
		array( '/tPJSOuDe8P7dcq7TxnEQOp0czl.jpg 2844 1600', 'he shaved his head, altered his appearance', 'A man with no hair and with glasses stands behind a glass door in the evening, in Fjord.' ),
		array( '/uwYuSfExetR3XkTDvUe6JLLmrgE.jpg 2847 1601', 'That is not random casting. It is a philosophy.', 'The towers of Gotham City in the evening.' ),
	),
	// Journal: James Gray’s Stubbornness Is the Point
	32055 => array(
		array( '/4QdZ0NO258JZrapcy2E5w3RL96l.jpg 2860 1609', 'Ad Astra was a studio compromise that still had his fingerprints all over the loneliness', 'An astronaut walks alone through thick orange dust.' ),
	),
	// Journal: Stephen Colbert Pitched Himself to Write a Lord of the Rings Movie, and Peter Jackson Said Yes
	31829 => array(
		array( '/zvIk3nsk3Nws8ajbS5fgLbPfsp0.jpg 1920 1080', 'people who treated Tolkien like scripture', 'The One Ring on a dark finger of armor. Its letters glow.' ),
		array( '/sC0QAZnT1YIsUF90872n3cZCvr5.jpg 2249 1265', 'publicly eating itself', 'Mount Doom burns behind the dark tower, under a red sky.' ),
	),
	// Journal: The Nightmare of Possession: How Curry Barker’s Obsession Subverts the “Hopeless Romantic”
	31881 => array(
		array( '/15baaheTOxyJvnzFw8Xv8otes5g.jpg 3840 2160', 'uses a supernatural novelty toy to bypass the vulnerability of rejection', 'Two hands hold a small box in red and yellow. Its name is One Wish Willow.' ),
	),
	// Journal: Brian Tyree Henry and Sebastian Stan Join The Batman: Part II, and Matt Reeves Keeps Building the Bench
	31828 => array(
		array( '/v5l8ADPYGhwToQJVqOFjxdjTk4D.jpg 2850 1603', 'the city is the character, not just the backdrop', 'The signs and screens of Gotham City in the night.' ),
	),
	// Journal: Almodóvar at Cannes Is Doing What Almodóvar Does Best
	32156 => array(
		array( '/poXZ38aoosuNWdZ59fMKHa9FRBo.jpg 1280 720', 'literally about a cult filmmaker drawing from the real tragedies of collaborators', 'A filmmaker in a yellow sweater looks at his computer, in front of red shelves with books.' ),
	),
	// Journal: Spielberg Walked Away from a Porgy and Bess Movie — and the Reason Matters
	33116 => array(
		array( '/vK4oEhMPtF19uUzZAlSfiGIBanN.jpg 2000 1125', 'Domingo is one of the best actors alive right now', 'A man in the costume of a king looks up in blue light, in Sing Sing.' ),
	),
	// Journal: Alex Proyas Is Making a Bahrain Leader Biopic, Which Tells You Everything About Where His Career Is Now
	31666 => array(
		array( '/cS992RPEJQ4S45IiNSLqlMl2ins.jpg 3840 2160', 'the audience that wanted Proyas to make another Dark City', 'A man looks down a wet street in green light. A red sign says: Food.' ),
	),
	// Journal: Jordana Brewster Wants Fast Forever to Shoot in Los Angeles, Which Would Be the Point
	31847 => array(
		array( '/nxIUvQ9Hwj3IiSUL4eM15BSY6JP.jpg 1426 802', 'a youth culture that actually existed in a real place', 'A crowd stands around a green car in the night, before a street race.' ),
	),
	// Journal: Michael Mann Is Treating Heat 2 Like a War Campaign
	32275 => array(
		array( '/bZuRxWIfZrMeXzQSqPEHRlzrrNV.jpg 3840 2160', 'Mann shot on location until the city bled through the screen', 'The lights of Los Angeles, seen through the window of a car in the night. The car glows red.' ),
	),
);
