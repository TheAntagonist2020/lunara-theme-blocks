<?php
/**
 * 5.16.0: a picture for each Journal article that had only words. Somebody looked at every one
 * of them, in the size and the cut that a reader sees.
 *
 * Article => the path of the picture at TMDB, its width and height, what it shows (the text for
 * a screen reader), its kind, and the point that stands in the middle of the frame, from 0 to 1.
 * A subject stands best to the right of that point, because the words of the article lie on the
 * left of a wide screen.
 *
 * The kinds: `film` is a still, `face` a portrait, and `other` a still of a film that somebody in
 * the headline did not make, such as the first film of a remake. That one never stands for the
 * story of a person.
 *
 * inc/journal-stories.php reads this file when it builds the stories. After a change here, raise
 * LUNARA_STORIES_FORMAT. A picture that an editor gives an article goes before the one here.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	103543 => array( '/bsoAg22remHKL5O0xJH0m9DX6Pu.jpg', 2560, 1440, 'Chinatown', 'film', array( .36, .42 ) ), // Casablanca and Chinatown Now Share a Landlord
	100189 => array( '/6t1Ea7Oq46jmtUpcm5ZTYws57Tq.jpg', 3840, 2160, 'Manhunter', 'film', array( .39, .4 ) ), // The Manhunter Final Cut Problem Is Really a Director’s Cut Problem
	32303 => array( '/wHbZr627WHFPMpfskRwX6NBgjxv.jpg', 2900, 1631, 'Shrek 5', 'film', array( .37, .4 ) ), // Lunara Film Journal — May 24, 2026
	32300 => array( '/lDrlJzuLdg2bKcvek4ZpmN3Lo47.jpg', 3588, 2020, 'Dune: Part Two', 'film', array( .42, .35 ) ), // The Midnight Library Is Cannes Market Catnip, and Everyone Knows It
	32299 => array( '/rQEfTB65F71Y2yIlAzv3GJ3m7Rz.jpg', 3840, 2160, 'All of a Sudden', 'film', array( .36, .6 ) ), // Cannes Jury Ices American Films, and the Oscar Tea Leaves Get Harder to Read
	32292 => array( '/cwAX59yVTiH1bRQckdWcymVCrdp.jpg', 3840, 2160, 'Fjord', 'film', array( .37, .5 ) ), // Mungiu Gets His Second Palme, and Neon’s Streak Stops Being a Fluke
	32287 => array( '/yCyS8WKA0xZWcfmKWog6P3nx8cc.jpg', 3555, 1999, 'Coward', 'film', array( .37, .5 ) ), // MUBI Keeps Building Its Dhont Bet
	32281 => array( '/gaH5vjWYFtaEFPVbcuXz9KQxRxG.jpg', 3840, 2160, 'Fatherland', 'film', array( .4, .4 ) ), // Cannes Is Leaking, and the Palme d’Or Race Already Feels Decided
	32277 => array( '/lMl7a0kjsLbJIqYfmO7eNa1gzl.jpg', 3840, 2160, 'Clarissa', 'film', array( .56, .6 ) ), // The Esiri Brothers’ Woolf Adaptation Already Has the Right Instinct
	32276 => array( '/7qPyXeyXJa4LHKJVQ1aT68r6z24.jpg', 1280, 720, 'Maniac Cop', 'other', array( .4, .4 ) ), // Nicolas Winding Refn Found the Perfect Partner for Maniac Cop
	32271 => array( '/8jHvHZPiw6h3Xfy0cv3m7H40O8e.jpg', 3840, 2160, 'After the Hunt', 'film', array( .36, .45 ) ), // Julia Roberts, Sony, and the Novel-You-Haven’t-Read-Yet Pipeline
	32270 => array( '/9RN7avxeE8MJArCU5GRLZS5xO4H.jpg', 2233, 1256, 'Is God Is', 'other', array( .37, .4 ) ), // Aleshea Harris Doesn’t Owe Tarantino a Thing
	32269 => array( '/w6DjFvXTXbSlG8pfGcqjBTjrSWc.jpg', 3100, 1744, 'Dune: Part Three', 'film', array( .47, .45 ) ), // Zendaya’s Schedule Sounds Brutal, and That’s the Point of the Interview
	32268 => array( '/ckFYFEIgqGF1u5mDMevwFqSyuSO.jpg', 3840, 2160, 'Everytime', 'film', array( .37, .5 ) ), // Sandra Wollner Wins Un Certain Regard, and the Jury Actually Got It Right
	32263 => array( '/50mCQ4lhJFED6ugaSQsn78cC83f.jpg', 3840, 2160, 'Edge of Tomorrow', 'film', array( .37, .55 ) ), // Doug Liman’s Bitcoin Is Begging Someone to Sue It
	32262 => array( '/nA0bMFS66n4Eac76dF7DiapH3eL.jpg', 2560, 1440, 'The Black Ball', 'film', array( .37, .4 ) ), // A Cannes Bidding War Tells You More About the Buyers Than the Film
	32256 => array( '/5FdVvMp9cnjXyPfVG18gW2c2rUc.jpg', 2732, 1536, 'Sheep in the Box', 'film', array( .37, .5 ) ), // Koreeda in Competition with a Robot-Son Drama Feels Exactly Right
	32255 => array( '/zxYp7GhqzcNqNSkjHoOdx0BEtOM.jpg', 3840, 2160, 'The Bourne Identity', 'film', array( .47, .4 ) ), // Doug Liman’s Bitcoin Sounds Like a Dare He’s Making to Himself
	32254 => array( '/xALthxMljyYKQK7e440lRJZ9HqY.jpg', 3840, 2160, 'I Love Boosters', 'film', array( .37, .4 ) ), // Boots Riley Shouldn’t Have to Beg for Screens
	32253 => array( '/3kYnfR6PN20bD4zshZfGza6jA6f.jpg', 3840, 2160, 'Sacrifice', 'film', array( .37, .4 ) ), // Netflix Bought Sacrifice Because Nobody Else Would
	32246 => array( '/hBXSeWI8TlpU2cO9ZhQzxDmUaxg.jpg', 3840, 2158, 'Rehearsals for a Revolution', 'film', array( .37, .4 ) ), // Pegah Ahangarani’s Iran Doc Wins the L’Oeil d’Or and Earns It
	32245 => array( '/kOOmtdsUgRzkWmXJufLvoBzLp7q.jpg', 3840, 2160, 'The Black Ball', 'film', array( .37, .4 ) ), // La Bola Negra Gets the Full Cannes Coronation Treatment
	32236 => array( '/5MUMB3aPEPEQPCIAaygXFUTWE9Y.jpg', 3840, 2160, 'Masters of the Universe', 'film', array( .4, .4 ) ), // Lunara Film Journal — May 22, 2026
	32232 => array( '/3Mc5kTtn4fPyjpFV1bXKqAnEqGd.jpg', 3520, 1980, 'Coward', 'film', array( .37, .4 ) ), // Lukas Dhont Gets His Cannes Coronation with Coward
	32223 => array( '/txuLigJucFLp5c7CTzO6KANCwSE.jpg', 3840, 2160, 'I\'m Still Here', 'other', array( .37, .35 ) ), // The Bolloré Letter Crosses Borders, and That’s When It Gets Real
	32221 => array( '/qzHXqn4zCTlXM7nLMxONinCtbL8.jpg', 3687, 2073, 'The Black Ball', 'film', array( .37, .4 ) ), // The Black Ball Hype Has a Familiar, Suspicious Shape
	32220 => array( '/afIh0heLLZ9Yne6zaxP8haQ9CRl.jpg', 3840, 2160, 'La Gradiva', 'film', array( .37, .4 ) ), // La Gradiva Wins Critics’ Week and Exposes Cannes’ Sidebar Problem
	32211 => array( '/zpaXBJAepYXWzv6PWLJ4X52dy3m.jpg', 1920, 1080, 'Earth, Wind & Fire', 'film', array( .37, .4 ) ), // Questlove’s Earth, Wind & Fire Doc Has the Obamas and HBO Behind It — But Does It Need Them?
	32209 => array( '/84Sh7J9uvMjqEqEyRsKXaiSBcjP.jpg', 3840, 2160, 'Victorian Psycho', 'film', array( .42, .4 ) ), // Maika Monroe Found Her Lane and Victorian Psycho Floors the Gas
	32207 => array( '/vqNSvCFknXObgqn7nOFrJVEeGht.jpg', 3840, 2160, 'Resident Evil', 'film', array( .6, .5 ) ), // Zach Cregger Is Betting First-Person Can Work Outside a Console
	32200 => array( '/uRexAIexfAJj0lcgTMGPvXaQkyK.jpg', 3840, 2160, 'Cold War', 'film', array( .39, .3 ) ), // Ewa Puszczyńska’s Filmography Is the Argument for the Producer-as-Auteur
	32198 => array( '/kULrojjyQYKYbJrjHTisCiXphpb.jpg', 3840, 2160, 'Victorian Psycho', 'film', array( .37, .4 ) ), // Maika Monroe Keeps Picking the Right Rooms to Walk Into
	32185 => array( '/epVMXf10WqFkONzKR8V76Ypj5Y3.jpg', 2841, 1598, 'Star Wars: The Last Jedi', 'other', array( .64, .5 ) ), // Lindelof’s Dead Star Wars Movie Sounds Like the One They Should Have Made
	32182 => array( '/fIwiFha3WPu5nHkBeMQ4GzEk0Hv.jpg', 2560, 1440, 'Everything Everywhere All at Once', 'film', array( .42, .35 ) ), // Is the Daniels’ Blank Check a Liberation or a Trap?
	32180 => array( '/58lOXVOP3IRRP2frmjRbV7VH3L9.jpg', 3840, 2160, '13 Hours: The Secret Soldiers of Benghazi', 'film', array( .62, .4 ) ), // Michael Bay and a Real Military Rescue Is Exactly the Film You Think It Is
	32167 => array( '/yaxQbxM6tcVlbVd0dOJp8QNcW0u.jpg', 3840, 2160, 'Annette', 'other', array( .36, .45 ) ), // Leos Carax and Jenna Ortega Is the Strangest Pairing of the Year and I’m Completely In
	32158 => array( '/6OqfTNZBprTqScvNpssXP1lUYqm.jpg', 3840, 2160, 'A River Runs Through It', 'film', array( .49, .5 ) ), // A Location Manager Gets a Lifetime Achievement Award and Honestly, Good
	32157 => array( '/243mCCyvQLXjccAd8EWER2jXLr8.jpg', 3840, 2160, 'Little Brother', 'film', array( .42, .4 ) ), // Matt Spicer Resurfaces After Eight Years and the Trailer Isn’t Helping
	32156 => array( '/jSRUPVcWo95Oq6mTaCg6R75B00Q.jpg', 2800, 1575, 'Bitter Christmas', 'film', array( .37, .4 ) ), // Almodóvar at Cannes Is Doing What Almodóvar Does Best
	32151 => array( '/VSY6yZpkBOnFpKqNBdzQ1QEztY.jpg', 2658, 1494, 'Possible Love', 'film', array( .4, .35 ) ), // Venice 2026 Speculation Has Started Before Cannes 2026 Has Even Ended
	32148 => array( '/s6aB9kjxNg0mu2361IkCUSpyHJV.jpg', 3200, 1800, 'No Other Choice', 'film', array( .39, .5 ) ), // Park Chan-wook Sells His Western and Warner Bros. Gets to Pretend It’s Still in the Auteur Business
	32143 => array( '/j4lHjRUrMtdKYXRTa7HbC3AHMvc.jpg', 1920, 1080, 'Diamond', 'film', array( .64, .4 ) ), // Andy Garcia Got His Nine Minutes in Cannes, but Diamond Still Has to Get Home
	32142 => array( '/uGy4DCmM33I7l86W7iCskNkvmLD.jpg', 3840, 2160, 'Rick and Morty', 'film', array( .42, .4 ) ), // Warner Bros. Wants a Rick and Morty Movie, and the Quiet Part Is the Interesting Part
	32139 => array( '/qZNZUVqN4jQlO4MqGVoWNdPSxfy.jpg', 3840, 2160, 'Pluribus', 'film', array( .37, .4 ) ), // Rhea Seehorn Keeps Picking Smart, and Running Could Be the Breakout
	32137 => array( '/3zoxrDh1XDr83M1gfb2YII7iUui.jpg', 1920, 1080, 'The Getaway', 'other', array( .45, .5 ) ), // Netflix Wants to Remake The Getaway, and Philip Barantini Is an Odd Fit
	32136 => array( '/dWzTM9VGD9a4nBbyMY8EyKKyJEc.jpg', 3840, 2160, 'Minotaur', 'film', array( .37, .4 ) ), // Zvyagintsev Returns, and the Temperature Is Exactly Where You’d Expect
	32135 => array( '/naJGUVlXMr5JzADLqel1WL7iqmV.jpg', 2560, 1438, 'Decision to Leave', 'film', array( .37, .5 ) ), // Park Chan-wook’s Western Just Became the Most Interesting Thing Warner Bros. Has Done in Years
	32120 => array( '/z7ptJiE8FKnKWaqWqvQRAz3fpu3.jpg', 3840, 2160, 'Conan the Barbarian', 'film', array( .37, .4 ) ), // Lunara Film Journal — May 19, 2026
	32116 => array( '/pFQSZg7sMdbkc4IofYfQTWFMB3C.jpg', 3840, 2160, 'The Mandalorian and Grogu', 'film', array( .37, .4 ) ), // When the Stunt Is the Story, the Movie Has Already Lost
	32111 => array( '/xx9OLdWbXV7H5mu85s7hvzcqTgN.jpg', 3840, 2160, 'The Unknown', 'film', array( .37, .4 ) ), // Léa Seydoux Wants Final Cut on Her Own Body
	32110 => array( '/6M9zaUr8dhcLMSVdOV1GRwEsEqr.jpg', 3200, 1800, 'Her Private Hell', 'film', array( .37, .4 ) ), // Nicolas Winding Refn Keeps Making the Same Dare
	32105 => array( '/s8zz8o7WnoMVTJSrMA7puiVBRLi.jpg', 2844, 1600, 'Fjord', 'film', array( .37, .4 ) ), // Lunara Film Journal — May 18, 2026
	32099 => array( '/3WT2NU7qXuvA3umFG2iEAeKfj1u.jpg', 2560, 1440, 'Athena', 'film', array( .37, .4 ) ), // Romain Gavras Gets the Louvre Heist Before the Paint Dries
	32096 => array( '/1on8a6DEzhBTjHOKyLWGyaG58jF.jpg', 3840, 2160, 'Fjord', 'film', array( .37, .4 ) ), // Cristian Mungiu Might Have Made the Best Film at Cannes by Refusing to Pick a Side
	32094 => array( '/epJWAJHkSIw5WN4cmuDwOOGZ3Cg.jpg', 3200, 1800, 'Her Private Hell', 'film', array( .37, .4 ) ), // Nicolas Winding Refn Returns to Film by Going Deeper Into the Void
	32089 => array( '/k0IlEEJ8lF3SfVmD2VzY1pqJF1p.jpg', 3840, 2160, 'Son of Saul', 'film', array( .37, .4 ) ), // Lunara Film Journal — May 18, 2026
	32084 => array( '/nsjh6qceR9ev0yI9ZSJHdWd04G7.jpg', 1920, 1080, 'Black Swan', 'film', array( .37, .35 ) ), // Lunara Film Journal — May 18, 2026
	32080 => array( '/2RxFCDsy6dumZxRrsd2966HKXst.jpg', 3840, 2160, 'Hope', 'film', array( .37, .4 ) ), // Lunara Film Journal — May 18, 2026
	32076 => array( '/dp9FPgUwPc2XIXYct2cQ1PgFv7f.jpg', 3840, 2160, 'Mobile Suit Gundam Hathaway: The Sorcery of Nymph Circe', 'film', array( .37, .4 ) ), // Gundam Doesn’t Need Your Permission
	32075 => array( '/1EwMiDKMDbKHK89JpaSZr8FQcOg.jpg', 3840, 2160, 'France', 'film', array( .46, .35 ) ), // Canal+ Declares War on Its Own Industry
	32074 => array( '/iQFuvVwQZlQRkQwMmwaCULH8etK.jpg', 3840, 2160, 'Hope', 'film', array( .6, .45 ) ), // Na Hong-jin Returns to Cannes, and That’s the Whole Story
	32070 => array( '/cdN7uvygA0AjzZPcsOspHKULLM3.jpg', 3840, 2160, 'The Brutalist', 'film', array( .64, .35 ) ), // Lunara Film Journal — May 17, 2026
	32067 => array( '/j4G9FX6aI0dJqQF5NTs7Ls8wSYv.jpg', 2560, 1440, 'Russian Doll', 'film', array( .55, .35 ) ), // Natasha Lyonne Started a Studio and Named It Like a Grad School Thesis
	32066 => array( '/jkQ5YuAWvzUWWqmd9mIfvfXUviu.jpg', 3840, 2160, 'The Beloved', 'film', array( .41, .5 ) ), // Bardem at Cannes, Saying the Quiet Part at Full Volume
	32065 => array( '/bdxQO37zXWAWBFwmWOBYzf4MER7.jpg', 3840, 2160, 'Skyfall', 'film', array( .59, .4 ) ), // The James Bond Audition Leak Is the Audition
	32064 => array( '/gH8pdqF9H3xzYjtSrz4xZt1rLpJ.jpg', 3840, 2160, 'The Fast and the Furious', 'film', array( .37, .35 ) ), // Vin Diesel Wrote a Cannes Op-Ed and It’s Exactly What You Think
	32058 => array( '/urnjWgyzMA6vz7irUqzfNqgqdMU.jpg', 3840, 2160, 'Trouble Every Day', 'film', array( .38, .45 ) ), // Lunara Film Journal — May 17, 2026
	32055 => array( '/w1Sudg2NKOO8hSiSa2IehObEHGt.jpg', 3840, 2160, 'Paper Tiger', 'film', array( .37, .4 ) ), // James Gray’s Stubbornness Is the Point
	32050 => array( '/uZtF2h8N7lr5nXxTCiwuJp9HiOQ.jpg', 3840, 2160, 'Minotaur', 'film', array( .37, .4 ) ), // Zvyagintsev Remaking Chabrol Is the Most Interesting Source-Material Choice at Cannes
	32049 => array( '/3ZtKaocN8y4ouc7cxht1VTOZZkA.jpg', 1920, 1080, 'Sheep in the Box', 'film', array( .37, .4 ) ), // Kore-eda’s Cannes Entry Got Three Minutes of Applause, and That’s Not the Compliment It Sounds Like
	32048 => array( '/9UAKA6ceZi6TgQwTAAMt7DWwYPI.jpg', 3840, 2160, 'There Will Be Blood', 'film', array( .37, .4 ) ), // NYFF Rejected There Will Be Blood, Which Tells You Everything About Festival Logic
	32042 => array( '/7vnUfqRLqQMSrIFIWceZSExA3rJ.jpg', 3840, 2160, 'Michael', 'film', array( .47, .4 ) ), // Lunara Film Journal — May 16, 2026
	32022 => array( '/cwoCKD5DVfb4vs4bDCyWkvE3frc.jpg', 3840, 2160, 'Sheep in the Box', 'film', array( .37, .4 ) ), // Koreeda Keeps Finding New Ways to Ask the Same Beautiful Question
	31941 => array( '/iNQlnhPFmJtrXeRa5Wm4QtQpyvS.jpg', 3648, 2052, 'Classified', 'film', array( .36, .35 ) ), // Aaron Eckhart Shooting Another Roel Reiné Action Movie in Bulgaria, Which Is Exactly What You’d Expect
	31937 => array( '/m5zcXuV4qR9fBgXjPndLIPOcasF.jpg', 2025, 1140, 'Club Kid', 'film', array( .37, .4 ) ), // Jordan Firstman Delivers the Cannes Surprise No One Saw Coming
	31883 => array( '/A8ZP4aE0gq9FrHydF9HU4LCmrtF.jpg', 3840, 2160, 'Gentle Monster', 'film', array( .37, .4 ) ), // Marie Kreutzer’s Gentle Monster Is Haunted by a Scandal That Has Nothing to Do With the Film
	31882 => array( '/8qPib09oR8HTrmWfdBT7rawisrF.jpg', 2844, 1600, 'Sonic the Hedgehog 4', 'film', array( .37, .4 ) ), // SONIC 4 FORTHCOMING
	31870 => array( '/MTKRsyB0DXhlbmJ6jQEUgjoIJK.jpg', 1920, 1080, 'Magic', 'other', array( .37, .4 ) ), // Sam Raimi Returns to Malevolent Object Horror With Magic Remake
	31862 => array( '/oAnoPXMcyfiDkWwbVyyhO5KLo1e.jpg', 3840, 2160, 'The Comeback King', 'film', array( .42, .4 ) ), // Judd Apatow Assembles the Comedian Murderer’s Row for The Comeback King, Which Means the Script Is Either Great or Nonexistent
	31860 => array( '/7Oh1xRB8QbMduhqXEUHKlnwxMJi.jpg', 3840, 2160, 'Mickey 17', 'film', array( .37, .5 ) ), // Bong Joon-ho Takes Full Blame for Mickey 17, Which Is Either Honesty or Damage Control
	31849 => array( '/gDRlw7GoA0OoLvijXNCTTdtAtNX.jpg', 1920, 1080, 'The Expendables', 'film', array( .36, .4 ) ), // Lunara Film Journal — May 15, 2026
	31847 => array( '/7sHktJV6gpffCVtuzb3l0YGmJu7.jpg', 1920, 1080, 'The Fast and the Furious', 'film', array( .62, .4 ) ), // Jordana Brewster Wants Fast Forever to Shoot in Los Angeles, Which Would Be the Point
	31820 => array( '/AiZF9poqlYoVu4T7f7ADzJe4H9W.jpg', 3840, 2160, 'Parallel Tales', 'film', array( .42, .4 ) ), // If Farhadi’s Cannes reception is this split, does that say more about the film or about how festivals decide what deserves protection?
	31819 => array( '/nYW1AEdFSaywWuyjkVxNTbJtHxI.jpg', 1920, 1080, 'Casablanca', 'film', array( .4, .35 ) ), // WBD Staffers Toast the Upfronts While Another Merger Looms Over the Company
	31793 => array( '/u7l5ggfgPQLbgxyROwxgz8gTO77.jpg', 3840, 2160, 'Scream VI', 'other', array( .42, .4 ) ), // Mishka Begins Production on Debut Feature My Boyfriend Is A Demon
	31781 => array( '/1LYWnmr5K3Hs3XEZ323bY0dBZsK.jpg', 2560, 1440, 'Summer of Soul', 'film', array( .4, .35 ) ), // BlackStar Film Festival Rebrands Ahead of 15th Anniversary
	31780 => array( '/gwDSI06DXMzSefKrtXMFabQge0K.jpg', 3840, 2160, 'The Insider', 'film', array( .42, .35 ) ), // UK Film Industry Launches Independent Complaints Body
	31779 => array( '/n7LXYfhGS89ZRMj8YaB9vRtQTpu.jpg', 3840, 2160, 'No Country for Old Men', 'other', array( .49, .35 ) ), // Residente Makes Feature Debut With Star-Packed Porto Rico
	31777 => array( '/78S80IGUbHIBHGHYyw8nmyAmF4e.jpg', 2752, 1548, 'Last Summer', 'film', array( .45, .35 ) ), // Catherine Breillat Adapts Simenon
	31769 => array( '/hmoNULa9OEIM5pCzXr1XnuTVgUT.jpg', 1280, 720, 'Until the End of the World', 'film', array( .42, .4 ) ), // A Spanish-Language Thriller Is Getting a Mexico Release in July, Which Only Matters If You Are in Mexico in July
	31768 => array( '/6FHAjDXgStAA1DVRB85nK6EDEjm.jpg', 3840, 2160, 'The Beach Boys', 'film', array( .47, .5 ) ), // A Beach Boys Documentary Is Focusing on “Sloop John B,” Which Seems Like the Least Interesting Song on Pet Sounds
	31767 => array( '/8TFN4lYaLv3ZODmeznH9sldHYrq.jpg', 1920, 1080, 'The Fast and the Furious', 'film', array( .36, .5 ) ), // Cannes Rolled Out The Fast and the Furious for Its 25th Anniversary, and the Dissonance Is the Point
	31766 => array( '/fRBCskgqUSBzsJwa6Ovhey3GJ9E.jpg', 3840, 2160, 'Sin City', 'film', array( .36, .45 ) ), // Robert Rodriguez Is Making Another Thriller in Austin, and the Ecosystem Never Blinks
	31759 => array( '/3F2EXWF1thX0BdrVaKvnm6mAhqh.jpg', 3840, 2160, 'The Rip', 'film', array( .37, .35 ) ), // Lunara Film Journal — May 14, 2026
	31709 => array( '/sQkRiQo3nLrQYMXZodDjNUJKHZV.jpg', 3840, 2160, 'Justice League Dark: Apokolips War', 'film', array( .36, .4 ) ), // Webtoon and Warner Bros. Animation Develop Four More Projects No One Asked For
	31707 => array( '/rgmbPGV7nbEXiHOkn600eCg53nU.jpg', 3840, 2160, 'MaXXXine', 'other', array( .43, .35 ) ), // Halsey, Avan Jogia, and Lilly Wachowski Walk Into a Psycho-Sexual Horror
	31706 => array( '/rQZ8OYKeZFFMktP2t1vhfPd89cr.jpg', 3840, 2160, 'The Legend of Zelda', 'film', array( .37, .5 ) ), // Nintendo Moves Zelda Up a Week, as If That Changes Anything
	31703 => array( '/8I1HB7zyGJ4FB6Q2jkbrJExF5EI.jpg', 3840, 2160, 'Teenage Sex and Death at Camp Miasma', 'film', array( .37, .4 ) ), // Schoenbrun Takes Orgasm Anxiety to Cannes
	31676 => array( '/kpqsljPQtWqPKJBTAEtoXtQZ9Ko.jpg', 3840, 2160, 'Heart of the Beast', 'film', array( .37, .4 ) ), // What Would Make You Show Up for a David Ayer Movie in September?
	31674 => array( '/5aMSQDHUYmYB6GPAO2wEfWArBwG.jpg', 1857, 1045, 'Teenage Sex and Death at Camp Miasma', 'film', array( .37, .4 ) ), // Jane Schoenbrun’s Cannes Entry Is About Not Being Able to Come
	31666 => array( '/lPyn3MsUn6qUXdSwNOka6fPwADU.jpg', 3840, 2160, 'The Crow', 'film', array( .59, .4 ) ), // Alex Proyas Is Making a Bahrain Leader Biopic, Which Tells You Everything About Where His Career Is Now
	31663 => array( '/4yxG6RR2aYbINURTFDIm8o3m9mE.jpg', 3820, 2149, 'A Woman\'s Life', 'film', array( .37, .4 ) ), // Cannes Loads Up on Filmmakers Hollywood Won’t Properly Fund
	31662 => array( '/z6H78tQNcryTO4sgDjg8Knc6H9W.jpg', 3840, 2160, 'Moana 2', 'other', array( .55, .4 ) ), // Josh D’Amaro Says He’s a Risk-Taker While Inheriting the Safest Studio in Hollywood
	31650 => array( '/yRDU00odN8kHIFJQobkoCKcL6Le.jpg', 1920, 1080, 'Fantasia', 'film', array( .62, .4 ) ), // Disney Animation’s SVP Says We Will Never Automate Taste, Which Is True but Also Beside the Point
	31645 => array( '/xN5z6SIHyH6BcDDKFggC7Y2Yrl9.jpg', 3200, 1800, 'Butterfly Jam', 'film', array( .37, .4 ) ), // Kantemir Balagov’s Butterfly Jam Collapses Under the Weight of Its Own Premise
	31644 => array( '/ae8RmfrVaFkWabGHcjLd5vTcLLd.jpg', 2560, 1440, 'Wildwood', 'film', array( .37, .4 ) ), // LAIKA’s Wildwood Trailer Lands as Stop-Motion’s Most Ambitious Swing This Year
	31634 => array( '/uRX55IogUFUoFolR059mPHs1jSG.jpg', 3200, 1800, 'The Man I Love', 'film', array( .37, .4 ) ), // Cannes 2026 Is Stacked with Palme Winners, Oscar Directors, and the Exact Kind of Prestige Anxiety the Festival Feeds On
	31633 => array( '/1xrQwkcF8HV0f3CfG0qOko9bRoy.jpg', 3840, 2160, 'The Electric Kiss', 'film', array( .37, .4 ) ), // Pierre Salvadori’s The Electric Kiss Opens Cannes with Lush Design and No Competitive Pressure
	31632 => array( '/sdZSjtGUTSN8B3al5o0f2WoQfQQ.jpg', 3840, 2160, 'Avatar: Fire and Ash', 'film', array( .42, .4 ) ), // Avatar: Fire and Ash Hits Disney+ After a 196-Day Window, Which Is the New Quiet Part Out Loud
	31631 => array( '/fosoUUjpi5pTCrGTtODAaMoCfZJ.jpg', 3840, 2160, 'Camp Rock 3', 'film', array( .59, .35 ) ), // Camp Rock 3 Returns in August Because Disney Needs Its Catalog to Work Twice
	31630 => array( '/gNdLJU9TxrpGx4dkZidjys3fyy0.jpg', 3840, 2160, 'Blade Runner 2049', 'film', array( .4, .45 ) ), // Canada Wants to Make AI Pay for Its Sources, and the Scramble Is Already On
	31621 => array( '/o9vn4I6KVgMk9wrhZ8MHgjPGVfm.jpg', 1920, 1080, '28 Years Later: The Bone Temple', 'film', array( .47, .3 ) ), // Alfie Williams Just Reminded Everyone That 28 Years Later 3 Might Still Exist
	31620 => array( '/iLGbLmi6aE97U7ma50CnH4aGWfj.jpg', 3840, 2160, 'Parallel Tales', 'film', array( .37, .4 ) ), // Cannes 2026 Asks You to Pick a Favorite in a Lineup That Barely Includes Hollywood
	31613 => array( '/mDq51miPyLE1P9bXwWopA27Dxv4.jpg', 3840, 2160, 'The Electric Kiss', 'film', array( .37, .4 ) ), // Vuelta Group Hits Cannes With 15 Films and a Commitment to Theatrical That Feels Like a Rebuke
	31612 => array( '/bFRiPtZrQXOsGVKvfsI3ywkzipZ.jpg', 1280, 720, 'Norma Rae', 'film', array( .47, .35 ) ), // Hollywood Labor and Incentive Politics Are Converging in Ways That Should Worry Everyone
	31611 => array( '/tfKxFPq4lel0bL80H0C6kGYKGEq.jpg', 3840, 2160, 'The Nun', 'other', array( .37, .45 ) ), // Gary Dauberman Is Adapting Nat Cassidy’s Rest Stop, and the Premise Is Already Doing the Work
	31609 => array( '/pzUz1pvhZRXQImPSDxk94VtoVNo.jpg', 500, 750, 'Rex Reed', 'face', array( .5, .23 ) ), // Rex Reed, 1937–2026
	31608 => array( '/1NAUkx0sDtk5X1T5JA2EzUmNVGR.jpg', 1920, 1080, 'Ally', 'film', array( .37, .4 ) ), // Bong Joon Ho Is Making a Family-Friendly Animated Film, and NEON Already Bought It
	31607 => array( '/cYCxDxQ1Y3Is3ag1SFf8mvMqSjn.jpg', 2852, 1604, 'Is God Is', 'film', array( .37, .4 ) ), // Is God Is Opens Strong, and the Hype Might Actually Be Earning Itself
	31518 => array( '/3HgNb4XRFVxwWP6XrES2oGOvHit.jpg', 3840, 2160, 'Silent Friend', 'film', array( .37, .45 ) ), // Lunara Film Journal — May 10, 2026
	31488 => array( '/lbRx0NYsWg11aVho3y8P3UEM4Ur.jpg', 1280, 720, 'Pencils Down! The 100 Days of the Writers Guild Strike', 'film', array( .36, .5 ) ), // Lunara Film Journal — May 10, 2026
	31451 => array( '/oSaXm7IK75DAGrPqohg39azR7OO.jpg', 3840, 2160, 'A Quiet Place Part II', 'film', array( .37, .35 ) ), // A Quiet Place Part III Is Shooting in New York, Which Means Krasinski Is Chasing Scale Again
	31450 => array( '/dqmMWNWfLnExDRpMtIMqI97GQFR.jpg', 3840, 2160, 'Backrooms', 'film', array( .47, .4 ) ), // Kane Parsons Got Osgood Perkins as a Producer, Which Is Either Perfect or Very Funny
	31449 => array( '/xBT0oNq6rsTFv4SxG5uGRIEOrq6.jpg', 3840, 2160, 'Michael', 'film', array( .52, .5 ) ), // Michael Holds Like an Event, Not a Biopic
	30789 => array( '/dB0CxRwLXJoOrRPUvsJjb2hnPtq.jpg', 3840, 2160, 'The Matrix Resurrections', 'film', array( .36, .45 ) ), // Village Roadshow Pays Warner Bros. $57M to Walk Away From The Matrix Resurrections
	30788 => array( '/4uaHnYDDpUTj0nCg6YqBKab50YW.jpg', 2855, 1606, 'The Batman: Part II', 'film', array( .47, .4 ) ), // Matt Reeves Teases The Batman Part II Test Shots and Snow Tires
	30787 => array( '/elB2EQs8gmlW0fVJvlhpzC9bmGo.jpg', 3840, 2160, 'The Neon Demon', 'film', array( .47, .4 ) ), // Nicolas Winding Refn Says The Neon Demon Inspired NEON’s Name
	30579 => array( '/7XzfTpfRVgkTPRoZVb94FefCa4r.jpg', 1920, 1080, 'War of the Worlds', 'film', array( .47, .4 ) ), // Bekmambetov Says the Quiet Part Loud
	30405 => array( '/AsnZYgCKfB4OXvzoJrw4Ld7mp89.jpg', 1920, 1080, 'Buffet Infinity', 'film', array( .36, .4 ) ), // Buffet Infinity Constructs Horror Entirely From Fake Commercials
	30404 => array( '/nyGJjd9ALDpGFHEaGoZ1DLB0zUE.jpg', 3840, 2160, 'The Emmy Awards', 'film', array( .42, .4 ) ), // Television Academy Backs California Post-Production Tax Credit Push
	30403 => array( '/k0Cuybu9ECuc47ODlHcIP8TJCZi.jpg', 3840, 2160, 'The Matrix Resurrections', 'film', array( .37, .4 ) ), // Village Roadshow Pays Warner Bros. $57 Million to Exit Matrix Resurrections
	30402 => array( '/nu1fARVd5xx8PKSdUeQTz0wtjyo.jpg', 1920, 1080, 'The Batman', 'film', array( .37, .6 ) ), // Matt Reeves Teases Snow and Batmobile Treads for The Batman Part II
	30401 => array( '/cBEX9lojYnT9JgUfa0X0KZkAmOB.jpg', 1770, 996, 'The Neon Demon', 'film', array( .42, .4 ) ), // Nicolas Winding Refn Says The Neon Demon Inspired NEON’s Name
	30386 => array( '/l2D8XPcANYIM7DJ4e9XYymzZovT.jpg', 2248, 1265, 'War of the Worlds', 'film', array( .49, .4 ) ), // Timur Bekmambetov Would Rather Be Streaming Than Respected
	30219 => array( '/6a0iDH5kuGyY6LtpFdotiWzChnf.jpg', 3840, 2158, 'Panic Carefully', 'film', array( .37, .4 ) ), // Sam Esmail Pushes ‘Panic Carefully’ to April 2027, Quietly Building Hype
	29620 => array( '/d8uIAcQLDHcMUYX0RZneCLl0DUG.jpg', 2834, 1594, 'The Devil Wears Prada 2', 'film', array( .4, .35 ) ), // The Prada Math Still Works
	29602 => array( '/hiKmpZMGZsrkA3cdce8a7Dpos1j.jpg', 3840, 2160, 'Parasite', 'film', array( .42, .4 ) ), // Bong Goes Animated, Neon Goes Patient
	29560 => array( '/zSkmzfFZAg1ly2nKUMB4G6cqmmq.jpg', 3840, 2160, 'Lee Cronin\'s The Mummy', 'film', array( .47, .4 ) ), // Cronin’s The Mummy Struggles for Identity
	29558 => array( '/v68cVspeNHIbSWKMubHAu5qRvF3.jpg', 1408, 792, 'Spaceballs: The New One', 'film', array( .47, .4 ) ), // Moranis Returns to Comedy’s Fold
	29557 => array( '/bicMU6xVD5deVyKP2azpyx7xkmH.jpg', 3840, 2160, 'Heart of the Beast', 'film', array( .37, .4 ) ), // Ayer’s Heart of the Beast Finds Its Fall Spot
	29527 => array( '/xleIwr1wUlWqvFHaU1PItf0YLrZ.jpg', 3000, 1688, 'Almost Famous', 'film', array( .42, .35 ) ), // Amazon Buys the Rom-Com, Skips the Theater
	29525 => array( '/wVJPuSrEsSWWTMzYH1xLClAWSkb.jpg', 3840, 2160, 'Red Rocks', 'film', array( .42, .35 ) ), // Dumont to Fortnight — The Snub Pattern Holds
	29524 => array( '/zJ97jNKvnt2BqOt4VsTpJx9fIJY.jpg', 2048, 1151, 'Rush Hour 2', 'film', array( .36, .4 ) ), // Rush Hour 4’s Budget Math Doesn’t Work Yet
	29523 => array( '/4QJQOaekgEkjCAh6DRDl1jFSJkl.jpg', 2560, 1440, 'Take Shelter', 'film', array( .36, .4 ) ), // Nichols Stays Home Again
	29522 => array( '/pNuwck4v3dBylK7hhYoWahFiCsL.jpg', 1920, 1080, 'Dark City', 'film', array( .37, .3 ) ), // Proyas Bets AI Can Finish What Budgets Couldn’t
	29520 => array( '/qU3kOz3ml9LwnG1CRHG995b82g6.jpg', 3838, 2160, 'Artificial', 'film', array( .37, .4 ) ), // Guadagnino’s AI Play Screens Hot
	29519 => array( '/dVsHY2PPAiFhhPD5x9pmOBZd8tB.jpg', 3676, 2068, 'Michael', 'film', array( .42, .4 ) ), // The Critic-Audience Gap Has Become the Story
	29502 => array( '/wyIhlSbqBS7ZsDbCQwGhuNIDYyq.jpg', 3840, 2160, 'The Mummy', 'film', array( .45, .45 ) ), // Universal Reshuffles the Legacy Deck
	29498 => array( '/coyHrYHD2xHhDoYD6o4uwoJ2o7b.jpg', 3840, 2160, 'Toy Story 5', 'film', array( .57, .45 ) ), // Toy Story Grows Up (A Little)
);
